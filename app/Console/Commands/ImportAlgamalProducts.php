<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportAlgamalProducts extends Command
{
    protected $signature = 'products:import-algamal
                            {file=algamal_products.json : JSON file in storage/app (scraped output or algamal_products_source.json)}
                            {--dry-run : Do not insert, only show what would be done}
                            {--skip-images : Do not download images}';

    protected $description = 'Import scraped Algamal products from JSON into DB and download images to storage';

    public function handle(): int
    {
        $file = $this->argument('file');
        $dryRun = $this->option('dry-run');
        $skipImages = $this->option('skip-images');

        $jsonPath = null;
        if (Storage::exists($file)) {
            $jsonPath = $file;
        } else {
            foreach ([storage_path('app/' . ltrim($file, '/')), storage_path('app/private/' . ltrim($file, '/'))] as $absolutePath) {
                if (is_file($absolutePath)) {
                    $jsonPath = $file;
                    break;
                }
            }
        }
        if (!$jsonPath) {
            $this->error("File not found: storage/app/{$file}");
            $this->info('Run: php artisan products:scrape-algamal first, or provide path to JSON.');
            return self::FAILURE;
        }

        $contents = (Storage::exists($jsonPath) ? Storage::get($jsonPath) : @file_get_contents(storage_path('app/' . $jsonPath))) ?: @file_get_contents(storage_path('app/private/' . $jsonPath));
        $products = json_decode($contents, true);
        if (!is_array($products)) {
            $this->error('Invalid JSON in ' . $file);
            return self::FAILURE;
        }

        // If products have no image_urls (e.g. imported from source file), try to merge from scraped file
        $scrapedPath = 'algamal_products.json';
        $scrapedContents = (Storage::exists($scrapedPath) ? Storage::get($scrapedPath) : @file_get_contents(storage_path('app/private/' . $scrapedPath))) ?: @file_get_contents(storage_path('app/' . $scrapedPath));
        if ($scrapedContents) {
            $scraped = json_decode($scrapedContents, true);
            if (is_array($scraped)) {
                $imagesByName = [];
                foreach ($scraped as $p) {
                    $name = $p['name_ar'] ?? '';
                    $imgs = $p['image_urls'] ?? $p['images'] ?? [];
                    if ($name !== '' && !empty($imgs)) {
                        $imagesByName[$name] = is_array($imgs) ? $imgs : [];
                    }
                }
                foreach ($products as &$row) {
                    if (empty($row['image_urls']) && empty($row['images'])) {
                        $name = $row['name_ar'] ?? '';
                        if (isset($imagesByName[$name])) {
                            $row['image_urls'] = $imagesByName[$name];
                        }
                    }
                }
                unset($row);
            }
        }

        $categoryById = Category::whereNull('parent_id')->pluck('id', 'slug')->all();
        $brandByName = Brand::pluck('id', 'name')->all();

        $defaultCategoryId = $categoryById['printers'] ?? array_values($categoryById)[0] ?? null;
        if (!$defaultCategoryId) {
            $this->error('No root categories found. Run migrations and CategorySeeder first.');
            return self::FAILURE;
        }

        $algamalBrandName = 'الجمال';
        if (!isset($brandByName[$algamalBrandName])) {
            if ($dryRun) {
                $this->warn("[dry-run] Would create brand: {$algamalBrandName}");
            } else {
                Brand::firstOrCreate(
                    ['name' => $algamalBrandName],
                    ['sort_order' => 999]
                );
                $brandByName = Brand::pluck('id', 'name')->all();
            }
        }
        $brandId = $brandByName[$algamalBrandName] ?? null;
        if (!$brandId && !$dryRun) {
            $this->error('Could not resolve brand الجمال. Run CategorySeeder and BrandSeeder first.');
            return self::FAILURE;
        }

        $withUrls = count(array_filter($products, fn ($p) => ! empty($p['image_urls'] ?? $p['images'] ?? [])));
        $this->info('Products in file with image_urls: ' . $withUrls . ' / ' . count($products));

        $dir = 'products/algamal';
        $bar = $this->output->createProgressBar(count($products));
        $bar->start();
        $productsWithImages = 0;

        foreach ($products as $i => $row) {
            $categorySlug = $row['category_slug'] ?? 'printers';
            $categoryId = $categoryById[$categorySlug] ?? $defaultCategoryId;
            $brandName = $row['brand_name'] ?? $algamalBrandName;
            $resolvedBrandId = $brandByName[$brandName] ?? $brandId;

            $imagePaths = [];
            $urls = $row['image_urls'] ?? $row['images'] ?? [];
            $urls = is_array($urls) ? array_values($urls) : [];

            if (!empty($urls)) {
                $firstUrl = null;
                foreach ($urls as $u) {
                    if (is_string($u) && str_starts_with($u, 'http')) {
                        $firstUrl = $u;
                        break;
                    }
                }
                // Try to download images; if all fail, we keep the first URL so product still has an image
                if (!$skipImages) {
                    $maxImages = 5;
                    foreach (array_slice($urls, 0, $maxImages) as $imgUrl) {
                        if (!is_string($imgUrl) || !str_starts_with($imgUrl, 'http')) {
                            continue;
                        }
                        $downloadedPath = $this->downloadImage($imgUrl, $dir, $i);
                        if ($downloadedPath) {
                            $imagePaths[] = $downloadedPath;
                        }
                    }
                }
                // Always ensure at least the first image URL is saved (download or external link)
                if (empty($imagePaths) && $firstUrl !== null) {
                    $imagePaths[] = $firstUrl;
                }
            }

            $nameAr = $row['name_ar'] ?? 'منتج الجمال ' . ($i + 1);
            $attrs = [
                'category_id' => $categoryId,
                'brand_id' => $resolvedBrandId,
                'name_ar' => $nameAr,
                'name_en' => $row['name_en'] ?? null,
                'description' => $row['description'] ?? ('منتج من مؤسسة الجمال للطباعة - ' . $nameAr),
                'price' => (float) ($row['price'] ?? 0),
                'old_price' => isset($row['old_price']) ? (float) $row['old_price'] : null,
                'badge' => $row['badge'] ?? null,
                'rating' => (float) ($row['rating'] ?? 0),
                'reviews' => (int) ($row['reviews'] ?? 0),
                'in_stock' => (bool) ($row['in_stock'] ?? true),
                'features' => $row['features'] ?? null,
                'machine_type' => $row['machine_type'] ?? null,
                'machine_sub_type' => $row['machine_sub_type'] ?? null,
                'sort_order' => 5000 + $i,
            ];
            if (! empty($imagePaths)) {
                $attrs['image'] = $imagePaths;
            }

            if (! $dryRun) {
                $product = Product::updateOrCreate(
                    [
                        'name_ar' => $attrs['name_ar'],
                        'brand_id' => $attrs['brand_id'],
                    ],
                    $attrs
                );
                // Save image via model so cast is applied correctly
                if (! empty($imagePaths)) {
                    $productsWithImages++;
                    $product->image = $imagePaths;
                    $product->saveQuietly();
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Imported ' . count($products) . ' products.');
        if (! $dryRun && $productsWithImages > 0) {
            $this->info('Products with images saved: ' . $productsWithImages);
        }
        if ($withUrls === 0) {
            $this->warn('No image_urls in JSON. Run: php artisan products:scrape-algamal then import algamal_products.json');
        }
        if ($dryRun) {
            $this->warn('Dry run: no changes written.');
        }

        // Verify one product has images in DB (reload from DB)
        if (! $dryRun && $brandId) {
            $sample = Product::where('brand_id', $brandId)->first();
            if ($sample) {
                $sample->refresh();
                $imgRaw = $sample->getRawOriginal('image');
                $count = is_array($sample->image) ? count($sample->image) : 0;
                $this->newLine();
                $this->line('Verification: "' . $sample->name_ar . '" (ID ' . $sample->id . ')');
                $this->line('  image raw in DB: ' . (is_string($imgRaw) ? strlen($imgRaw) . ' chars' : (is_null($imgRaw) ? 'NULL' : gettype($imgRaw))));
                $this->line('  image count (after cast): ' . $count);
                if ($count > 0) {
                    $first = is_array($sample->image) ? ($sample->image[0] ?? '') : '';
                    $this->line('  first image: ' . (strlen($first) > 70 ? substr($first, 0, 70) . '...' : $first));
                } else {
                    $this->warn('  No images on this product - check merge and image_paths in loop.');
                }
            }
        }

        return self::SUCCESS;
    }

    private function downloadImage(string $url, string $dir, int $productIndex): ?string
    {
        try {
            $response = Http::timeout(20)
                ->connectTimeout(10)
                ->withOptions(['verify' => true])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Referer' => 'https://www.algamal-print.com/',
                    'Accept' => 'image/avif,image/webp,image/apng,image/svg+xml,image/*,*/*;q=0.8',
                ])
                ->get($url);

            if (!$response->successful()) {
                return null;
            }

            $body = $response->body();
            $contentType = $response->header('Content-Type') ?? '';
            $ext = 'jpg';
            if (str_contains($contentType, 'png')) {
                $ext = 'png';
            } elseif (str_contains($contentType, 'gif')) {
                $ext = 'gif';
            } elseif (str_contains($contentType, 'webp')) {
                $ext = 'webp';
            } elseif (preg_match('/\.(jpe?g|png|gif|webp)/i', $url, $m)) {
                $ext = strtolower($m[1]);
                if ($ext === 'jpeg') {
                    $ext = 'jpg';
                }
            }

            $filename = Str::slug(pathinfo(parse_url($url, PHP_URL_PATH) ?: 'img', PATHINFO_FILENAME)) ?: 'img';
            $filename = $filename . '-' . $productIndex . '-' . Str::random(4) . '.' . $ext;
            $path = $dir . '/' . $filename;

            Storage::disk('public')->put($path, $body);

            return $path;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
