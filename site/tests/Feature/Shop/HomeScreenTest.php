<?php

namespace Tests\Feature\Shop;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Home screen (protocol Step 10, item 30): the manifest and its icons, the offline page, and a service worker that
 * keeps only static files and that one page (never prices, pages or orders).
 */
class HomeScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_links_the_manifest_whose_icons_exist(): void
    {
        $this->get('/menu')->assertOk()->assertSee('rel="manifest"', false);

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
    }

    public function test_the_offline_page_says_no_connection_and_not_that_the_site_is_down(): void
    {
        $page = file_get_contents(public_path('offline.html'));

        $this->assertStringContainsString('ما في اتصال', $page);
        $this->assertStringContainsString('You are offline', $page);
        $this->assertStringNotContainsStringIgnoringCase('maintenance', $page);
    }

    public function test_the_service_worker_keeps_only_static_files_and_the_offline_page(): void
    {
        $worker = file_get_contents(public_path('sw.js'));

        preg_match('/const STATIC = (\/.+\/);/', $worker, $static);
        $this->assertSame('/^\/(build\/assets|fonts|images|icons|story)\//', $static[1]);
        preg_match('/const PRECACHE = \[(.+)\];/', $worker, $precache);
        $this->assertSame('OFFLINE, "/icons/icon-192.png"', $precache[1]);
        // Pages always come from the network
        $this->assertStringContainsString('event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)))', $worker);
        $this->assertSame(1, substr_count($worker, 'cache.put('));
    }
}
