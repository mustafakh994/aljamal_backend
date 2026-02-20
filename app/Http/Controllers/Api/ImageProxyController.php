<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Proxy external product images. Caches successful responses to disk so images load even when the origin blocks later requests.
 */
class ImageProxyController extends Controller
{
    private const ALLOWED_HOSTS = [
        'lh3.googleusercontent.com',
        'lh4.googleusercontent.com',
        'lh5.googleusercontent.com',
        'lh6.googleusercontent.com',
        'googleusercontent.com',
        'www.algamal-print.com',
        'algamal-print.com',
    ];

    private const CACHE_DIR = 'products/proxy';

    public function __invoke(Request $request): Response
    {
        $url = $request->query('url');
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return $this->placeholder();
        }
        $host = parse_url($url, PHP_URL_HOST);
        $allowed = false;
        foreach (self::ALLOWED_HOSTS as $h) {
            if ($host === $h || str_ends_with($host ?? '', '.' . $h)) {
                $allowed = true;
                break;
            }
        }
        if (! $allowed) {
            return $this->placeholder();
        }

        $cacheKey = md5($url);
        $ext = $this->extFromUrl($url);
        $cachePath = self::CACHE_DIR . '/' . $cacheKey . $ext;

        // Serve from cache if we have it
        if (Storage::disk('public')->exists($cachePath)) {
            $body = Storage::disk('public')->get($cachePath);
            $contentType = $this->contentTypeForExt($ext);

            return response($body, 200, [
                'Content-Type' => $contentType,
                'Cache-Control' => 'public, max-age=31536000',
                'Access-Control-Allow-Origin' => '*',
            ]);
        }

        // Fetch from origin
        try {
            $response = Http::timeout(15)
                ->withOptions(['verify' => true])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Referer' => 'https://www.algamal-print.com/',
                    'Accept' => 'image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
                ])
                ->get($url);
        } catch (\Throwable $e) {
            return $this->placeholder();
        }

        if (! $response->successful()) {
            return $this->placeholder();
        }

        $body = $response->body();
        $contentType = $response->header('Content-Type');
        if (! $contentType || ! str_contains($contentType, 'image/')) {
            $contentType = $this->contentTypeForExt($ext);
        } else {
            $contentType = explode(';', $contentType)[0];
        }

        try {
            Storage::disk('public')->put($cachePath, $body);
        } catch (\Throwable $e) {
            // still return the image
        }

        return response($body, 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=86400',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    private function placeholder(): Response
    {
        $cachePath = 'products/placeholder.png';
        if (! Storage::disk('public')->exists($cachePath)) {
            $png = $this->createPlaceholderPng();
            if ($png) {
                Storage::disk('public')->put($cachePath, $png);
            }
        }
        $body = Storage::disk('public')->exists($cachePath)
            ? Storage::disk('public')->get($cachePath)
            : $this->tinyGrayPng();
        return response($body, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    private function createPlaceholderPng(): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $img = @imagecreatetruecolor(400, 400);
        if (! $img) {
            return null;
        }
        $gray = imagecolorallocate($img, 235, 235, 235);
        imagefill($img, 0, 0, $gray);
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return $png ?: null;
    }

    /** Minimal 1x1 gray PNG when GD not available */
    private function tinyGrayPng(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true) ?: '';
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

    private function contentTypeForExt(string $ext): string
    {
        return match (strtolower($ext)) {
            '.png' => 'image/png',
            '.gif' => 'image/gif',
            '.webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
