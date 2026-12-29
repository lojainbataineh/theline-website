<?php

namespace Tests\Feature\Shop;

use App\Livewire\Checkout;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The legal-pages step: /privacy and /terms describe what the site really does (lines for switched-off features
 * stay hidden), the no-returns line on the bag and the receipt, the checkout's terms box saved on the order, and
 * the daily clean-up the privacy policy promises.
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_terms_show_the_returns_section_and_the_shops_real_rules(): void
    {
        $this->get('/terms')->assertOk()
            ->assertSee('id="returns"', false)
            ->assertSee('جميع الطلبات نهائية، ولا يوجد إرجاع أو استبدال بعد استلام الطلب')
            ->assertSee('الدفع نقداً عند الاستلام فقط.')
            ->assertSee('التوصيل للبيت غير متاح حالياً.')
            ->assertSee('0.50 دينار عن كل شخص')
            ->assertSee(__('legal.version', ['version' => config('shop.legal.terms_version')]))
            ->assertDontSee('نقاط الولاء');

        $this->get('/locale/en?redirect=/terms');
        $this->get('/terms')->assertOk()->assertSee('All orders are final.')->assertSee('Payment is cash on receipt only.');
    }

    public function test_lines_for_switched_off_features_stay_hidden_and_show_once_on(): void
    {
        $this->get('/privacy')->assertOk()
            ->assertSee('رقم 24 لسنة 2023')
            ->assertSee('Google Firebase')
            ->assertDontSee('خرائط Google')
            ->assertDontSee('صورة إيصال التحويل')
            ->assertDontSee('سجل نقاطك');

        config(['shop.delivery.enabled' => true, 'shop.payments.cliq.enabled' => true, 'shop.loyalty.enabled' => true]);

        $this->get('/privacy')->assertSee('خرائط Google')->assertSee('صورة إيصال التحويل')->assertSee('سجل نقاطك');
        $this->get('/terms')->assertSee('نقاط الولاء')->assertDontSee('التوصيل للبيت غير متاح حالياً.')
            ->assertSee(route('points.terms'));
    }

    public function test_the_menu_and_footer_link_both_pages(): void
    {
        $this->get('/menu')->assertOk()
            ->assertSee('href="'.route('terms').'"', false)
            ->assertSee('href="'.route('privacy').'"', false);
    }

    public function test_the_bag_shows_the_no_returns_line_linked_to_the_returns_section(): void
    {
        app(Cart::class)->add(Product::factory()->create(['price' => 2.5])->id, 1);

        $this->get('/checkout')->assertOk()
            ->assertSee(__('legal.no_returns'))
            ->assertSee(route('terms').'#returns', false);
    }

    public function test_the_order_is_refused_without_the_box_and_keeps_the_terms_version_with_it(): void
    {
        app(Cart::class)->add(Product::factory()->create(['price' => 2.5])->id, 1);

        $checkout = Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')
            ->set('phone', '0791234567')
            ->call('signIn')
            ->assertSet('step', 2)
            ->assertSee(__('legal.accept_returns'))
            ->assertSet('acceptTerms', false)
            ->call('placeOrder')
            ->assertHasErrors(['acceptTerms' => 'accepted']);

        $this->assertSame(0, Order::count());

        $checkout->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $order = Order::sole();
        $this->assertSame('2026-12-29', $order->terms_version);
        $this->assertNotNull($order->terms_accepted_at);
    }

    public function test_the_api_adds_the_terms_and_older_orders_carry_null(): void
    {
        $agreed = Order::factory()->create(['terms_version' => '2026-12-29', 'terms_accepted_at' => now()]);
        $older = Order::factory()->create();
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);

        $this->getJson('/api/v1/orders/'.$agreed->reference)->assertOk()
            ->assertJsonPath('data.terms.version', '2026-12-29')
            ->assertJsonPath('data.number', $agreed->number);
        $this->getJson('/api/v1/orders/'.$older->reference)->assertOk()->assertJsonPath('data.terms', null);
    }

    public function test_the_receipt_ends_with_the_no_returns_line(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('ops.print', $order))
            ->assertOk()
            ->assertSee(__('legal.no_returns', [], 'ar'));
    }

    public function test_the_clean_up_deletes_only_what_the_policy_no_longer_keeps(): void
    {
        $old = Order::factory()->create(['created_at' => now()->subYears(5)->subDay()]);
        $recent = Order::factory()->create(['created_at' => now()->subYears(4)]);
        $gone = $old->customer;
        WaiterCall::factory()->create(['created_at' => now()->subYears(6)]);
        ContactMessage::factory()->create(['created_at' => now()->subMonths(13)]);
        $keptMessage = ContactMessage::factory()->create(['created_at' => now()->subMonths(11)]);
        $gone->forceFill(['created_at' => now()->subYears(6)])->save();

        $this->artisan('shop:prune', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(2, Order::count());

        $this->artisan('shop:prune')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        $this->assertModelMissing($gone);
        $this->assertModelExists($recent->customer);
        $this->assertSame(0, WaiterCall::count());
        $this->assertSame([$keptMessage->id], ContactMessage::pluck('id')->all());
        $this->assertSame(1, Customer::count());
    }
}
