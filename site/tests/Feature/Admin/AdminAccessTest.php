<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;

class AdminAccessTest extends AdminTestCase
{
    /**
     * Admin pages staff may open: the dashboard and the orders. Everything else is the owner's.
     */
    private const STAFF_PAGES = [
        'filament.admin.pages.dashboard',
        'filament.admin.resources.orders.index',
        'filament.admin.resources.orders.view',
    ];

    public function test_guests_go_to_the_admin_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_an_account_without_a_role_is_refused(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    /**
     * Loyalty pages: an owner with the "manage loyalty" permission only (FEATURE-REVIEW item 13).
     */
    private const LOYALTY_PAGES = [
        'filament.admin.pages.loyalty.settings',
        'filament.admin.resources.loyalty-rewards.index',
    ];

    public function test_every_admin_url_follows_the_role(): void
    {
        $owner = User::factory()->owner()->create(['manage_loyalty' => true]);
        $plainOwner = User::factory()->owner()->create();
        $staff = User::factory()->staff()->create();
        $urls = $this->adminUrls();

        $this->assertGreaterThanOrEqual(16, count($urls), 'Every admin page should be listed.');

        foreach ($urls as $name => $url) {
            $this->actingAs($owner)->get($url)->assertOk();

            $plain = $this->actingAs($plainOwner)->get($url);
            in_array($name, self::LOYALTY_PAGES, true) ? $plain->assertForbidden() : $plain->assertOk();

            $response = $this->actingAs($staff)->get($url);
            in_array($name, self::STAFF_PAGES, true)
                ? $response->assertOk()
                : $response->assertForbidden();
        }

        // The live orders screen is for both; the table QR cards are the owner's
        $this->actingAs($staff)->get(route('ops.board'))->assertOk();
        $this->actingAs($staff)->get(route('ops.qr'))->assertForbidden();
        $this->actingAs($owner)->get(route('ops.qr'))->assertOk();
    }

    public function test_staff_see_only_their_menu(): void
    {
        $this->asStaff();

        $this->get('/admin')->assertOk()
            ->assertSee('/admin/orders', false)
            ->assertDontSee('/admin/products', false)
            ->assertDontSee('/admin/settings/payments', false)
            ->assertDontSee('/admin/users', false)
            ->assertDontSee('/admin/reports', false);
    }

    public function test_the_owner_sees_the_whole_menu(): void
    {
        $this->asOwner();
        $this->seed(CatalogSeeder::class);

        $this->get('/admin')->assertSee('/admin/products', false)->assertSee('/admin/settings/payments', false)
            ->assertSee('/admin/reports', false)->assertSee('/admin/users', false);
        $this->assertSame(10, Category::where('visible', true)->count());
    }

    public function test_the_admin_switches_between_arabic_and_english(): void
    {
        $owner = $this->asOwner();

        $this->get('/admin/orders')->assertSee('الطلبات')->assertSee('dir="rtl"', false);

        $this->get('/admin-language')->assertRedirect();
        $this->assertSame('en', $owner->fresh()->locale);
        $this->get('/admin/orders')->assertSee('Orders')->assertSee('dir="ltr"', false);

        $this->get('/admin-language');
        $this->assertSame('ar', $owner->fresh()->locale);
    }

    /**
     * Every GET page of the admin panel, with a real record for pages that open one.
     *
     * @return array<string, string>
     */
    private function adminUrls(): array
    {
        $this->seed(CatalogSeeder::class);

        $records = [
            'orders' => Order::factory()->create()->reference,
            'products' => Product::first()->id,
            'customers' => Customer::factory()->create()->id,
            'categories' => Category::first()->id,
            'sales-units' => SalesUnit::factory()->create()->id,
            'contact-messages' => ContactMessage::create(['first_name' => 'Test', 'last_name' => 'Guest', 'phone' => '0790000000', 'email' => 'test@example.com', 'message' => 'Hello'])->id,
            'users' => User::factory()->staff()->create()->id,
        ];

        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => in_array('GET', $route->methods(), true)
                && str_starts_with((string) $route->getName(), 'filament.admin.')
                && ! str_contains((string) $route->getName(), '.auth.'))
            ->mapWithKeys(function (Route $route) use ($records): array {
                preg_match('/resources\.([a-z-]+)\./', $route->getName(), $match);
                $parameters = in_array('record', $route->parameterNames(), true) ? ['record' => $records[$match[1]]] : [];

                return [$route->getName() => route($route->getName(), $parameters)];
            })
            ->all();
    }
}
