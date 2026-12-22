<?php

namespace App\Console\Commands;

use App\Shop\WebImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * The one way from the project's sources of truth into the site:
 *   ../data/menu.json   -> database/data/menu.json    (read by CatalogSeeder)
 *   ../data/scenes.json -> resources/data/scenes.json (the home-page story)
 *   ../assets/          -> public/images/             (web-sized JPEG / PNG made with PHP GD; originals untouched)
 *   ../prototype/img/scene, ../prototype/media -> public/story/ (story posters and videos, paths as in scenes.json)
 * The copies are committed, so a server never needs the project folders.
 */
#[Signature('shop:sync-data {--no-images : Copy the JSON files only}')]
#[Description('Copy menu.json, scenes.json and web-sized images from the project folders into the site')]
class SyncShopData extends Command
{
    public function handle(): int
    {
        $data = config('shop.project_data_path');

        if (! is_dir($data)) {
            $this->error("Project data folder not found: {$data}");

            return self::FAILURE;
        }

        $this->copyFile("{$data}/menu.json", config('shop.menu_json'));
        $this->copyFile("{$data}/scenes.json", config('shop.story.path'));

        if (! $this->option('no-images')) {
            $this->syncStoryMedia();
            $this->syncImages();
        }

        $this->info('Done. Run `php artisan db:seed` to load the catalogue.');

        return self::SUCCESS;
    }

    private function copyFile(string $from, string $to): void
    {
        File::ensureDirectoryExists(dirname($to));
        File::copy($from, $to);
        $this->line('  '.basename($from).' → '.str_replace(base_path().'/', '', $to));
    }

    private function syncStoryMedia(): void
    {
        $prototype = config('shop.prototype_path');
        $target = public_path('story');

        foreach (['img/scene', 'media'] as $folder) {
            if (is_dir("{$prototype}/{$folder}") && count(File::allFiles("{$prototype}/{$folder}")) > 0) {
                File::ensureDirectoryExists("{$target}/{$folder}");
                File::copyDirectory("{$prototype}/{$folder}", "{$target}/{$folder}");
            }
        }

        $this->line('  story media → public/story');
    }

    private function syncImages(): void
    {
        if (! WebImage::supported()) {
            $this->warn('  PHP GD with JPEG, PNG and WebP is missing: images were not rebuilt. The committed images stay as they are.');

            return;
        }

        $root = dirname(config('shop.project_assets_path'));
        $assets = config('shop.project_assets_path');
        $menu = json_decode(File::get(config('shop.menu_json')), true, flags: JSON_THROW_ON_ERROR);
        $jobs = [];

        foreach ($menu['products'] as $product) {
            if ($product['image']) {
                // Landscape studio shots carry a small sparkle mark in the bottom-right corner: cut it off (DESIGN.md §7)
                $jobs[] = ["{$root}/{$product['image']}", "images/products/{$product['id']}.jpg", 640, 'jpeg', 'studio'];
            }
        }

        foreach ($menu['categories'] as $category) {
            if ($category['image']) {
                $jobs[] = ["{$root}/{$category['image']}", "images/categories/{$category['id']}.jpg", 640, 'jpeg', null];
            }
            if ($category['image_menu_tab']) {
                $jobs[] = ["{$root}/{$category['image_menu_tab']}", "images/categories/{$category['id']}-tab.jpg", 160, 'jpeg', 'square'];
            }
        }

        $jobs[] = ["{$assets}/brand/logo.png", 'images/logo-wordmark-512.png', 512, 'png', null];
        $jobs[] = ["{$assets}/brand/instagram-profile.jpg", 'favicon.png', 64, 'png', 'square'];
        $jobs[] = ["{$assets}/brand/instagram-profile.jpg", 'apple-touch-icon.png', 150, 'png', 'square'];
        $jobs[] = ["{$assets}/banners/home-about-bg.jpg", 'images/banners/cafe.jpg', 1600, 'jpeg', null];

        $count = 0;
        foreach ($jobs as [$from, $to, $size, $format, $cut]) {
            try {
                WebImage::make($from, public_path($to), $size, $format, $cut);
                $count++;
            } catch (RuntimeException $e) {
                $this->warn('  '.$e->getMessage());
            }
        }

        $this->line("  {$count} images → public/images");
    }
}
