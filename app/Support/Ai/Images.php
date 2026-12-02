<?php

namespace App\Support\Ai;

use App\Models\Product;
use App\Support\Media;

/**
 * Photos for AI calls: scaled down to a long edge of 1280 px and sent as
 * base64 JPEG (enough for the model, cheaper and faster).
 */
class Images
{
    public const EDGE = 1280;

    /** @return array{data: string, mediaType: string}|null */
    public static function fromBytes(string $bytes, int $edge = self::EDGE): ?array
    {
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $edge / max($width, $height));
        if ($scale < 1) {
            $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));
            imagedestroy($image);
            $image = $resized;
        }

        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);

        return ['data' => base64_encode($jpeg), 'mediaType' => 'image/jpeg'];
    }

    /** One saved product photo (from the media disk), or null when it can't be read. */
    public static function fromPath(string $path): ?array
    {
        $bytes = rescue(fn () => Media::disk()->get($path), null, false);

        return $bytes ? self::fromBytes($bytes) : null;
    }

    /**
     * A product's saved photos, main photo first.
     *
     * @return list<array{data: string, mediaType: string}>
     */
    public static function forProduct(Product $product, int $max = 4): array
    {
        return $product->images()->orderByDesc('is_primary')->orderBy('id')->take($max)->pluck('path')
            ->map(fn ($path) => self::fromPath($path))
            ->filter()
            ->values()
            ->all();
    }

    /** @param list<array{data: string, mediaType: string}> $images */
    public static function blocks(array $images): array
    {
        return array_map(fn ($i) => ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => $i['mediaType'], 'data' => $i['data']]], $images);
    }
}
