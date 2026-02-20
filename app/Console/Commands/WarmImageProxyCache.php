<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Client\Response;

/**
 * Pre-fetch external product images and save to proxy cache so they load without hitting the origin each time.
 */
class WarmImageProxyCache extends Command
{
    protected $signature = 'products:warm-image-proxy
                            {--limit=50 : Max number of products to process}
                            {--force : Re-fetch even if cached}';

    protected $description = 'Fetch external product images and save to storage so the image proxy can serve them';

    private const CACHE_DIR = 'products/proxy';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        $force = $this->option('force');

        $products = Product::whereNotNull('image')->limit($limit)->get();
        $bar = $this->output->createProgressBar($products->count());
        $bar->start();

        $cached = 0;
        $failed = 0;

        foreach ($products as $product) {
            $images = $product->image;
            if (! is_array($images)) {
                $images = $images ? [$images] : [];
            }
            foreach ($images as $url) {
                if (! is_string($url) || ! str_starts_with($url, 'http')) {
                    continue;
                }
                $cacheKey = md5($url);
                $ext = $this->extFromUrl($url);
                $cachePath = self::CACHE_DIR . '/' . $cacheKey . $ext;

                if (! $force && Storage::disk('public')->exists($cachePath)) {
                    $cached++;
                    continue;
                }

                $response = $this->fetchImage($url);
                if ($response && $response->successful() && strlen($response->body()) > 100) {
                    try {
                        Storage::disk('public')->put($cachePath, $response->body());
                        $cached++;
                    } catch (\Throwable $e) {
                        $failed++;
                    }
                } else {
                    $failed++;
                }
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Cached: ' . $cached . ' | Failed/skipped: ' . $failed);

        return self::SUCCESS;
    }

    /** Try several strategies; Google often blocks server requests. */
    private function fetchImage(string $url): ?Response
    {
        $attempts = [
            [
                'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
                'Referer' => 'https://www.google.com/',
            ],
            [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Referer' => 'https://www.algamal-print.com/',
            ],
            [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Referer' => null,
            ],
            [
                'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15',
                'Referer' => 'https://www.algamal-print.com/',
            ],
        ];

        foreach ($attempts as $headers) {
            try {
                $req = Http::timeout(12)
                    ->withHeaders([
                        'User-Agent' => $headers['User-Agent'],
                        'Accept' => 'image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
                    ]);
                if (! empty($headers['Referer'])) {
                    $req = $req->withHeaders(['Referer' => $headers['Referer']]);
                }
                $response = $req->get($url);
                if ($response->successful() && strlen($response->body()) > 100) {
                    return $response;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    private function extFromUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if ($path && preg_match('/\.(jpe?g|png|gif|webp)(\?|$)/i', $path, $m)) {
            $e = strtolower($m[1]);
            return $e === 'jpeg' ? '.jpg' : '.' . $e;
        }
        return '.jpg';
    }
}
