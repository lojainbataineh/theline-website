<?php

namespace App\Shop;

use GdImage;
use RuntimeException;

/**
 * Web-sized copies of the shop's images, made with PHP GD (JO LION used macOS `sips`; GD runs on any server).
 * Never upscales. Originals are only read.
 */
class WebImage
{
    public static function supported(): bool
    {
        if (! function_exists('gd_info')) {
            return false;
        }

        $info = gd_info();

        return ! empty($info['JPEG Support']) && ! empty($info['PNG Support']) && ! empty($info['WebP Support']);
    }

    /**
     * @param  'jpeg'|'png'  $format
     * @param  'studio'|'square'|null  $cut  studio: drop the bottom-right mark of a landscape studio shot; square: centre square
     */
    public static function make(string $from, string $to, int $maxSide, string $format = 'jpeg', ?string $cut = null): void
    {
        if (! is_file($from)) {
            throw new RuntimeException("missing: {$from}");
        }

        $image = self::load($from);
        $width = imagesx($image);
        $height = imagesy($image);

        if ($cut === 'studio' && $width >= 1300 && $height < $width * 0.62) {
            $image = self::crop($image, 0, 0, min($width, 1270), min($height, 700));
        } elseif ($cut === 'square') {
            $side = min($width, $height);
            $image = self::crop($image, intdiv($width - $side, 2), intdiv($height - $side, 2), $side, $side);
        }

        $image = self::fit($image, $maxSide, $format);

        if (! is_dir(dirname($to))) {
            mkdir(dirname($to), 0755, true);
        }

        $ok = $format === 'png' ? imagepng($image, $to, 9) : imagejpeg($image, $to, 80);

        if (! $ok) {
            throw new RuntimeException("could not write: {$to}");
        }
    }

    private static function load(string $path): GdImage
    {
        $image = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'webp' => @imagecreatefromwebp($path),
            'png' => @imagecreatefrompng($path),
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException("cannot read: {$path}");
        }

        return $image;
    }

    private static function crop(GdImage $image, int $x, int $y, int $width, int $height): GdImage
    {
        $cropped = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);

        if (! $cropped instanceof GdImage) {
            throw new RuntimeException('crop failed');
        }

        return $cropped;
    }

    /**
     * Scales the longest side down to $maxSide. JPEG gets a white background where the source was transparent.
     */
    private static function fit(GdImage $image, int $maxSide, string $format): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);

        if ($format === 'png') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        } else {
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        }

        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }
}
