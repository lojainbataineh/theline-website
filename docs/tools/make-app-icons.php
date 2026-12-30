<?php

/**
 * Makes the home-screen icons (protocol Step 10, item 30) from the shop's logo, with PHP GD so it runs on any server:
 *   php docs/tools/make-app-icons.php
 * Reads assets/brand/logo.png (black on white) and writes site/public/icons/: icon-192.png, icon-512.png,
 * icon-maskable-512.png (the logo inside the 80 % safe zone) and site/public/apple-touch-icon.png (180 px).
 * The logo is drawn in the site's cream on its dark Option C background. The original stays untouched.
 */
$root = dirname(__DIR__, 2);
$logo = imagecreatefrompng("$root/assets/brand/logo.png");
$size = imagesx($logo);

// The art sits in the middle of a wide white margin: keep the central 56 %
$crop = (int) round($size * 0.56);
$offset = (int) round(($size - $crop) / 2);
$art = imagecrop($logo, ['x' => $offset, 'y' => $offset, 'width' => $crop, 'height' => $crop]);
imagedestroy($logo);

$bg = [16, 12, 9];      // #100c09, the site's theme colour
$ink = [243, 231, 214]; // cream

/** Draws the logo at [$scale] of [$px] on the dark background; dark pixels of the logo become cream. */
function icon(GdImage $art, int $px, float $scale, array $bg, array $ink): GdImage
{
    $out = imagecreatetruecolor($px, $px);
    imagefill($out, 0, 0, imagecolorallocate($out, ...$bg));
    $inner = (int) round($px * $scale);
    $small = imagecreatetruecolor($inner, $inner);
    imagecopyresampled($small, $art, 0, 0, 0, 0, $inner, $inner, imagesx($art), imagesy($art));
    $start = (int) round(($px - $inner) / 2);
    for ($y = 0; $y < $inner; $y++) {
        for ($x = 0; $x < $inner; $x++) {
            $c = imagecolorsforindex($small, imagecolorat($small, $x, $y));
            $t = 1 - (($c['red'] + $c['green'] + $c['blue']) / 765); // 1 = black logo ink
            if ($t <= 0.02) {
                continue;
            }
            $mix = array_map(fn ($b, $i) => (int) round($b + ($i - $b) * $t), $bg, $ink);
            imagesetpixel($out, $start + $x, $start + $y, imagecolorallocate($out, ...$mix));
        }
    }
    imagedestroy($small);

    return $out;
}

@mkdir("$root/site/public/icons", 0755, true);
foreach ([
    'icons/icon-192.png' => [192, 0.88],
    'icons/icon-512.png' => [512, 0.88],
    'icons/icon-maskable-512.png' => [512, 0.72],
    'apple-touch-icon.png' => [180, 0.88],
] as $file => [$px, $scale]) {
    $image = icon($art, $px, $scale, $bg, $ink);
    imagepng($image, "$root/site/public/$file", 9);
    imagedestroy($image);
    echo "site/public/$file\n";
}
