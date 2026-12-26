<?php

namespace App\Shop;

use Illuminate\Support\Facades\Log;

/**
 * The home-page scroll story, read from data/scenes.json (synced to resources/data/scenes.json).
 * Scenes are never hard-coded: this class only resolves media paths and drops buttons that point at items or
 * categories that are not on the menu, so every button leads to a real item or channel.
 */
class Story
{
    public function __construct(private Catalog $catalog) {}

    /**
     * @return array<string, mixed>|null null when the file is missing or has no scenes (the page then shows the menu teaser only)
     */
    public function config(): ?array
    {
        $path = config('shop.story.path');

        if (! is_file($path)) {
            Log::warning("Story file not found: {$path}");

            return null;
        }

        $config = json_decode(file_get_contents($path), true);

        if (! is_array($config) || empty($config['scenes']) || ! is_array($config['scenes'])) {
            Log::warning('scenes.json has no scenes; the story is skipped.');

            return null;
        }

        unset($config['_meta']);
        $config['scenes'] = array_map(fn (array $scene): array => $this->resolveScene($scene), $config['scenes']);

        return $config;
    }

    /**
     * @param  array<string, mixed>  $scene
     * @return array<string, mixed>
     */
    private function resolveScene(array $scene): array
    {
        foreach (['poster', 'video', 'video_mobile'] as $field) {
            if (! empty($scene['media'][$field])) {
                $scene['media'][$field] = $this->mediaUrl($scene['media'][$field]);
            }
        }

        $scene['buttons'] = array_values(array_filter(
            array_map(fn (array $button): ?array => $this->resolveButton($scene['id'], $button), $scene['buttons'] ?? [])
        ));

        if (isset($scene['reveal'])) {
            $scene['reveal'] = $this->resolveReveal($scene['id'], $scene['reveal']);
        }

        if (isset($scene['build'])) {
            $build = $scene['build'];
            $build['addons'] = array_values(array_filter($build['addons'] ?? [], fn ($id): bool => $this->orderable((int) $id, $scene['id'])));
            if (isset($build['meal']) && ! $this->orderable((int) $build['meal'], $scene['id'])) {
                $build['meal'] = null;
            }
            $scene['build'] = $build;
        }

        return $scene;
    }

    /**
     * The Option C stage: media paths become URLs, and a chapter whose product is missing or unavailable is dropped
     * (with its chapter stop), so every chapter opens a real menu item.
     *
     * @param  array<string, mixed>  $reveal
     * @return array<string, mixed>
     */
    private function resolveReveal(string $sceneId, array $reveal): array
    {
        foreach ($reveal['intro'] ?? [] as $key => $value) {
            if (is_string($value) && preg_match('/\.(webp|png|jpe?g|mp4)$/i', $value)) {
                $reveal['intro'][$key] = $this->mediaUrl($value);
            }
        }

        $stops = $reveal['stops'] ?? [];
        $chapters = [];
        $kept = [];
        foreach ($reveal['chapters'] ?? [] as $i => $chapter) {
            if (! $this->orderable((int) ($chapter['product'] ?? 0), $sceneId)) {
                continue;
            }
            foreach (['drink', 'ingredient'] as $field) {
                if (! empty($chapter[$field])) {
                    $chapter[$field] = $this->mediaUrl($chapter[$field]);
                }
            }
            $chapters[] = $chapter;
            $kept[] = $stops[$i] ?? null;
        }
        $reveal['chapters'] = $chapters;
        $reveal['stops'] = array_values(array_filter($kept, fn ($s): bool => $s !== null));

        foreach ($reveal['films'] ?? [] as $name => $film) {
            foreach (['video', 'video_mobile', 'poster'] as $field) {
                if (! empty($film[$field])) {
                    $reveal['films'][$name][$field] = $this->mediaUrl($film[$field]);
                }
            }
        }

        return $reveal;
    }

    /**
     * @param  array<string, mixed>  $button
     * @return array<string, mixed>|null
     */
    private function resolveButton(string $sceneId, array $button): ?array
    {
        $action = $button['action'] ?? null;

        if (in_array($action, ['item', 'add_item'], true) && ! $this->orderable((int) ($button['product'] ?? 0), $sceneId)) {
            return null;
        }

        if ($action === 'menu' && isset($button['category'])
            && ! $this->catalog->sections()->contains('id', (int) $button['category'])) {
            Log::warning("scenes.json: scene {$sceneId} points at category {$button['category']}, which is not on the menu; the button opens the whole menu.");
            $button['category'] = null;
        }

        return $button;
    }

    private function orderable(int $productId, string $sceneId): bool
    {
        $ok = (bool) $this->catalog->product($productId)?->isOrderable();

        if (! $ok) {
            Log::warning("scenes.json: scene {$sceneId} points at product {$productId}, which is missing or unavailable; skipped.");
        }

        return $ok;
    }

    private function mediaUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(rtrim(config('shop.story.media_url'), '/').'/'.ltrim($path, '/'));
    }
}
