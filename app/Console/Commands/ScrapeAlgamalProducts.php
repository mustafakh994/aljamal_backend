<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ScrapeAlgamalProducts extends Command
{
    protected $signature = 'products:scrape-algamal
                            {--output=algamal_products.json : Output JSON file in storage/app}
                            {--merge : Merge with existing algamal_products_source.json}';

    protected $description = 'Scrape product names and images from algamal-print.com and save JSON for import';

    private string $baseUrl = 'https://www.algamal-print.com';

    public function handle(): int
    {
        $output = $this->option('output');
        $merge = $this->option('merge');

        $this->info('Loading source product list...');
        $sourcePath = 'algamal_products_source.json';
        $source = [];
        if (Storage::exists($sourcePath)) {
            $source = json_decode(Storage::get($sourcePath), true) ?: [];
        }
        if (empty($source)) {
            $absolutePath = storage_path('app/' . $sourcePath);
            if (is_file($absolutePath)) {
                $source = json_decode(file_get_contents($absolutePath), true) ?: [];
            }
        }
        if (empty($source)) {
            $this->warn('No algamal_products_source.json found. Create storage/app/algamal_products_source.json with name_ar, category_slug, brand_name.');
            return self::FAILURE;
        }

        $this->info('Fetching main page for links and images...');
        $html = $this->fetchUrl($this->baseUrl . '/');
        $mainImages = $this->extractImages($html, $this->baseUrl);
        $links = $this->extractLinks($html);

        $products = [];
        foreach ($source as $i => $row) {
            $nameAr = $row['name_ar'] ?? '';
            $product = [
                'name_ar' => $nameAr,
                'name_en' => $row['name_en'] ?? null,
                'description' => $row['description'] ?? ('منتج من مؤسسة الجمال للطباعة - ' . $nameAr),
                'price' => $row['price'] ?? 0,
                'old_price' => $row['old_price'] ?? null,
                'image_urls' => $row['image_urls'] ?? [],
                'category_slug' => $row['category_slug'] ?? 'printers',
                'brand_name' => $row['brand_name'] ?? 'الجمال',
                'in_stock' => $row['in_stock'] ?? true,
            ];

            $slug = $this->nameToSlug($nameAr);
            foreach ($links as $href => $title) {
                if ($this->matchesProduct($nameAr, $title) || $this->matchesProduct($nameAr, $href)) {
                    $pageUrl = str_starts_with($href, 'http') ? $href : $this->baseUrl . '/' . ltrim($href, '/');
                    $this->info("  Fetching: {$title}");
                    $pageHtml = $this->fetchUrl($pageUrl);
                    $pageImages = $this->extractImages($pageHtml, $pageUrl);
                    if (!empty($pageImages)) {
                        $product['image_urls'] = array_values(array_unique(array_merge($product['image_urls'], $pageImages)));
                    }
                    $desc = $this->extractText($pageHtml);
                    if (!empty($desc)) {
                        $product['description'] = $desc;
                    }
                    break;
                }
            }

            if (empty($product['image_urls']) && !empty($mainImages) && isset($mainImages[$i % count($mainImages)])) {
                $product['image_urls'][] = $mainImages[$i % count($mainImages)];
            }

            $products[] = $product;
            $this->line("  [{$nameAr}] images: " . count($product['image_urls']));
        }

        $json = json_encode($products, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        Storage::put($output, $json);
        $this->info('Saved ' . count($products) . ' products to storage/app/' . $output);
        $this->info('Run: php artisan products:import-algamal ' . $output);

        return self::SUCCESS;
    }

    private function fetchUrl(string $url): string
    {
        try {
            $response = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'])
                ->get($url);
            return $response->successful() ? $response->body() : '';
        } catch (\Throwable $e) {
            $this->warn("  Fetch failed: {$url} - " . $e->getMessage());
            return '';
        }
    }

    private function extractImages(string $html, string $baseUrl): array
    {
        $images = [];
        if (preg_match_all('/<img[^>]+src\s*=\s*["\']([^"\']+)["\']/i', $html, $m)) {
            foreach ($m[1] as $src) {
                $src = trim($src);
                if (str_contains($src, 'data:') || str_contains($src, 'placeholder') || str_contains($src, 'pixel')) {
                    continue;
                }
                if (!str_starts_with($src, 'http')) {
                    $src = rtrim($baseUrl, '/') . '/' . ltrim($src, '/');
                }
                $images[] = $src;
            }
        }
        if (preg_match_all('/url\s*\(\s*["\']?([^"\')\s]+)["\']?\s*\)/i', $html, $m)) {
            foreach ($m[1] as $src) {
                $src = trim($src);
                if (!str_starts_with($src, 'http')) {
                    $src = rtrim($baseUrl, '/') . '/' . ltrim($src, '/');
                }
                if (preg_match('/\.(jpg|jpeg|png|gif|webp)(\?|$)/i', $src)) {
                    $images[] = $src;
                }
            }
        }
        return array_values(array_unique($images));
    }

    private function extractLinks(string $html): array
    {
        $links = [];
        if (preg_match_all('/<a[^>]+href\s*=\s*["\']([^"\']+)["\'][^>]*>([^<]*)</i', $html, $m)) {
            foreach ($m[1] as $i => $href) {
                $href = trim($href);
                $title = trim(strip_tags($m[2][$i] ?? ''));
                if ($href === '#' || str_starts_with($href, 'javascript:')) {
                    continue;
                }
                $links[$href] = $title;
            }
        }
        return $links;
    }

    private function extractText(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html);
        $text = strip_tags($html);
        $text = preg_replace('/\s+/u', ' ', $text);
        $text = trim($text);
        return mb_substr($text, 0, 2000);
    }

    private function nameToSlug(string $name): string
    {
        $name = preg_replace('/\s*[×x]\s*/', '-', $name);
        return preg_replace('/[^\p{L}\p{N}-]/u', '-', $name);
    }

    private function matchesProduct(string $nameAr, string $titleOrHref): bool
    {
        $normalize = fn ($s) => preg_replace('/\s+/', '', preg_replace('/[×x]/', 'x', $s));
        $a = $normalize($nameAr);
        $b = $normalize($titleOrHref);
        return $a !== '' && ($a === $b || str_contains($b, $a) || str_contains($a, mb_substr($b, 0, 10)));
    }
}
