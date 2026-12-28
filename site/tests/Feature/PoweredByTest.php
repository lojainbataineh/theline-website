<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/**
 * Baianati's credit line (protocol Step 10b): every page ends with exactly one "Powered by" line.
 * The page list comes from the routes, so a new page without the line fails here.
 */
class PoweredByTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Parameterless GET pages of the site, read from the router (API, admin and package routes excluded). */
    private function pagePaths(): array
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => in_array('GET', $r->methods(), true))
            ->filter(fn (Route $r) => in_array('web', $r->gatherMiddleware(), true))
            ->map(fn (Route $r) => '/'.ltrim($r->uri(), '/'))
            ->reject(fn (string $uri) => str_contains($uri, '{'))
            ->reject(fn (string $uri) => preg_match('#^/(admin|api|livewire|sanctum|filament|_boost|storage|up)\b#', $uri) === 1)
            ->unique()->values()->all();
    }

    private function assertOneLine(string $path, string $html): void
    {
        $this->assertSame(1, substr_count($html, 'data-powered-by'), "Expected one credit line on {$path}");
        $this->assertStringContainsString('https://baianati.com', $html, "Credit link missing on {$path}");
    }

    public function test_every_storefront_and_team_page_ends_with_one_credit_line(): void
    {
        $owner = User::factory()->owner()->create();
        $checked = 0;

        foreach ($this->pagePaths() as $path) {
            $response = str_starts_with($path, '/ops') && $path !== '/ops/login'
                ? $this->actingAs($owner)->get($path)
                : $this->get($path);

            if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
                continue; // redirects, JSON endpoints and downloads carry no page
            }

            $this->assertOneLine($path, $response->getContent());
            $checked++;
            auth()->logout();
        }

        $this->assertGreaterThanOrEqual(10, $checked, 'Too few pages were checked; the route filter is probably wrong.');
    }

    public function test_the_order_print_page_carries_the_line_on_screen_only(): void
    {
        $owner = User::factory()->owner()->create();
        $order = Order::factory()->create();

        $html = $this->actingAs($owner)->get(route('ops.print', $order))->assertOk()->getContent();

        $this->assertOneLine('print', $html);
        $this->assertStringContainsString('@media print{.pb{display:none!important}}', $html);
    }

    public function test_the_admin_and_its_sign_in_page_carry_the_line(): void
    {
        $this->assertOneLine('/admin/login', $this->get('/admin/login')->assertOk()->getContent());

        $owner = User::factory()->owner()->create();
        $this->assertOneLine('/admin', $this->actingAs($owner)->get('/admin')->assertOk()->getContent());
    }

    public function test_the_shops_own_error_pages_carry_the_line(): void
    {
        $html = $this->get('/no-such-page-here')->assertNotFound()->getContent();

        $this->assertOneLine('404', $html);
        $this->assertStringContainsString('الصفحة مش موجودة', $html);
    }
}
