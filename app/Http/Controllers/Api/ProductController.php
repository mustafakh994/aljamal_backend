<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * List products with filters. Response shape matches frontend Product type.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'brand']);

        if ($request->filled('category')) {
            $slug = $request->category;
            $query->whereHas('category', function ($q) use ($slug) {
                $q->where('slug', $slug)
                    ->orWhereHas('parent', fn ($p) => $p->where('slug', $slug));
            });
        }
        if ($request->filled('machineType')) {
            $query->where('machine_type', $request->machineType);
        }
        if ($request->filled('machineSubType')) {
            $query->where('machine_sub_type', $request->machineSubType);
        }
        if ($request->filled('brand')) {
            $query->whereHas('brand', fn ($q) => $q->where('name', $request->brand));
        }
        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qry) use ($q) {
                $qry->where('name_ar', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$q}%"));
            });
        }

        $sort = $request->get('sort', 'default');
        match ($sort) {
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderBy('price', 'desc'),
            'rating' => $query->orderBy('rating', 'desc'),
            'name' => $query->orderBy('name_ar'),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };

        $perPage = (int) $request->get('per_page', 50);
        $products = $query->paginate(min($perPage, 100));

        $data = $products->getCollection()->map(fn (Product $p) => $this->formatProduct($p));
        $products->setCollection($data);

        return response()->json([
            'success' => true,
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $product = Product::with(['category', 'brand'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->formatProduct($product),
        ]);
    }

    /**
     * Featured products (have badge).
     */
    public function featured(): JsonResponse
    {
        $products = Product::with(['category', 'brand'])
            ->whereNotNull('badge')
            ->where('badge', '!=', '')
            ->orderBy('sort_order')
            ->limit(20)
            ->get()
            ->map(fn (Product $p) => $this->formatProduct($p));

        return response()->json([
            'success' => true,
            'data' => $products->values()->all(),
        ]);
    }

    private function formatProduct(Product $p): array
    {
        $images = $p->image ?? [];
        
        // Ensure images is an array
        if (!is_array($images)) {
            $images = $images ? [$images] : [];
        }
        
        // Convert storage paths to full URLs. External URLs returned as-is so app can load directly
        $formattedImages = array_map(function ($image) {
            if (! $image) {
                return '';
            }
            if (str_starts_with($image, 'http')) {
                // Return direct URL; if your app cannot load it (blocked), use: proxyBase + encodeURIComponent(image)
                return $image;
            }
            if (str_starts_with($image, 'products/')) {
                return asset('storage/' . $image);
            }
            if (str_starts_with($image, 'storage/')) {
                return asset($image);
            }
            if (! str_starts_with($image, '/')) {
                return asset('storage/' . $image);
            }
            return asset($image);
        }, $images);
        
        // Filter out empty images
        $formattedImages = array_filter($formattedImages);
        
        // Get first image for backward compatibility
        $firstImage = count($formattedImages) > 0 ? $formattedImages[0] : '';
        $imageProxy = ($firstImage && str_starts_with($firstImage, 'http'))
            ? (request()->getSchemeAndHttpHost() . '/api/v1/image-proxy?url=' . rawurlencode($firstImage))
            : null;

        // Determine video URL: prefer explicit video_url, then stored video_path
        $videoUrl = null;
        if (! empty($p->video_url)) {
            $videoUrl = $p->video_url;
        } elseif (! empty($p->video_path)) {
            $videoUrl = $this->toStorageUrl($p->video_path);
        }

        // Determine brochure URL from stored path
        $brochureUrl = null;
        if (! empty($p->brochure_path)) {
            $brochureUrl = $this->toStorageUrl($p->brochure_path);
        }

        return [
            'id' => $p->id,
            'name' => $p->name_ar,
            'nameEn' => $p->name_en,
            'description' => $p->description,
            'price' => (float) $p->price,
            'oldPrice' => $p->old_price ? (float) $p->old_price : null,
            'image' => $firstImage,
            'imageProxy' => $imageProxy, // Use this if direct image URL does not load (e.g. CORS)
            'images' => array_values($formattedImages),
            'category' => $p->category?->slug ?? '',
            'brand' => $p->brand?->name ?? '',
            'badge' => $p->badge,
            'rating' => (float) $p->rating,
            'reviews' => (int) $p->reviews,
            'inStock' => (bool) $p->in_stock,
            'features' => $p->features ?? [],
            'machineType' => $p->machine_type,
            'machineSubType' => $p->machine_sub_type,
            'videoUrl' => $videoUrl,
            'brochureUrl' => $brochureUrl,
        ];
    }

    /**
     * Convert a storage path into a full URL, similar to images.
     */
    private function toStorageUrl(string $path): string
    {
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            return asset($path);
        }

        if (! str_starts_with($path, '/')) {
            return asset('storage/' . $path);
        }

        return asset($path);
    }
}
