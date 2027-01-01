<?php

namespace Tests\Feature\Shop;

use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ordering with a name and phone and no WhatsApp code: a phone number never opens another customer's profile.
 */
class SignInWithoutCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(Cart::class)->add(Product::factory()->create(['price' => 3])->id, 1);
    }

    public function test_it_works_in_production_and_asks_for_no_code(): void
    {
        $this->app['env'] = 'production';

        Livewire::test(Checkout::class)
            ->call('proceed')->assertSet('signInOpen', true)
            ->assertSee(__('checkout.who'))->assertDontSee('رمز التحقق')->assertDontSee('إرسال الرمز')
            ->set('name', 'Test Guest')->set('phone', '0791234567')->call('signIn')
            ->assertHasNoErrors()->assertSet('step', 2);
    }

    public function test_a_known_phone_opens_a_new_profile_and_shows_nothing_of_its_owner(): void
    {
        $owner = Customer::factory()->create(['name' => 'Phone Owner', 'phone' => '0791234567']);
        $order = Order::factory()->create(['customer_id' => $owner->id, 'customer_phone' => $owner->phone]);

        $stranger = CustomerSession::signIn('Stranger', '0791234567');

        $this->assertFalse($stranger->is($owner));
        $this->assertSame('Phone Owner', $owner->fresh()->name);
        $this->get('/orders')->assertOk()->assertDontSee($order->reference);
    }

    public function test_the_device_cookie_brings_the_same_customer_back_after_the_session_ends(): void
    {
        $customer = CustomerSession::signIn('Test Guest', '0791234567');
        $token = Cookie::queued(CustomerSession::DEVICE_COOKIE)->getValue();
        $this->assertSame(hash('sha256', $token), $customer->fresh()->device_hash);
        $order = Order::factory()->create(['customer_id' => $customer->id]);

        $this->flushSession();
        $this->get('/orders')->assertDontSee($order->reference);
        $this->withCookie(CustomerSession::DEVICE_COOKIE, $token)->get('/orders')->assertSee($order->reference);
        $this->withCookie(CustomerSession::DEVICE_COOKIE, str_repeat('x', 64))->get('/orders')->assertDontSee($order->reference);
    }

    public function test_too_many_profiles_from_one_device_are_stopped(): void
    {
        config(['shop.limits.profile.device' => [2, 60]]);
        $page = Livewire::test(Checkout::class)->set('name', 'Test Guest')->set('phone', '0791234567');

        $page->call('signIn')->assertHasNoErrors();
        $page->call('signIn')->assertHasNoErrors();
        $page->call('signIn')->assertHasNoErrors();
        $page->call('signIn')->assertHasErrors('phone');
    }
}
