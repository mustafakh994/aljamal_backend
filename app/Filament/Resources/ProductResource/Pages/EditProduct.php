<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $images = $this->normalizeImagesToLocalOnly($data['image'] ?? null, $this->record->image ?? null);
        $data['image'] = ! empty($images) ? $images : null;
        unset($data['image_urls']);

        return $data;
    }

    /** Keep only local storage paths; never save image URLs. */
    private function normalizeImagesToLocalOnly($uploaded, $existing = null): array
    {
        $out = [];
        $raw = is_array($uploaded) ? $uploaded : ($uploaded ? [$uploaded] : []);
        foreach ($raw as $img) {
            if (is_string($img) && $img !== '' && ! str_starts_with($img, 'http')) {
                $out[] = $img;
            }
        }
        if (empty($out) && $existing) {
            $existing = is_array($existing) ? $existing : [$existing];
            foreach ($existing as $img) {
                if (is_string($img) && $img !== '' && ! str_starts_with($img, 'http')) {
                    $out[] = $img;
                }
            }
        }
        return array_values(array_unique($out));
    }

    public function savePastedImage(string $base64Data): string
    {
        $binary = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64Data), true);
        if ($binary === false || strlen($binary) < 100) {
            throw new \InvalidArgumentException('Invalid image data');
        }
        if (strlen($binary) > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Image must be under 5MB');
        }
        $ext = 'png';
        if (str_starts_with($binary, "\xFF\xD8")) {
            $ext = 'jpg';
        } elseif (str_starts_with($binary, "\x89PNG")) {
            $ext = 'png';
        } elseif (str_starts_with($binary, 'GIF8')) {
            $ext = 'gif';
        } elseif (str_starts_with($binary, "\x52\x49\x46\x46")) {
            $ext = 'webp';
        }
        $path = 'products/' . uniqid('img_', true) . '.' . $ext;
        \Illuminate\Support\Facades\Storage::disk('public')->put($path, $binary);

        $current = $this->form->getState()['image'] ?? [];
        $current = is_array($current) ? $current : ($current ? [$current] : []);
        $current[] = $path;
        $this->form->fill(['image' => $current]);

        return $path;
    }
}
