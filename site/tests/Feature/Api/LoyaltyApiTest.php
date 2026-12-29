<?php

namespace Tests\Feature\Api;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\LoyaltyReward;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\Loyalty\Points;
use App\Shop\PlaceOrder;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The app's loyalty section (FEATURE-REVIEW item 13): the "manage loyalty" permission is checked by the server on
 * every request; the rule, the rewards and manual changes follow the web admin's rules.
 */
class LoyaltyApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_only_an_owner_with_the_permission_reaches_loyalty(): void
    {
        $customer = Customer::factory()->create();

        Sanctum::actingAs(User::factory()->staff()->create(['manage_loyalty' => true]), ['ops']);
        $this->getJson('/api/v1/loyalty/settings')->assertForbidden();
        $this->getJson('/api/v1/loyalty/rewards')->assertForbidden();
        $this->postJson("/api/v1/customers/{$customer->id}/loyalty/adjust", ['points' => 5, 'reason' => 'x', 'key' => (string) Str::uuid()])->assertForbidden();

        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $this->getJson('/api/v1/loyalty/settings')->assertForbidden();
        $this->getJson('/api/v1/me')->assertJsonPath('data.manage_loyalty', false);
        // An owner without the permission still sees the balance, like the customer page
        $this->getJson("/api/v1/customers/{$customer->id}/loyalty")->assertOk()->assertJsonPath('data.can_adjust', false);

        Sanctum::actingAs(User::factory()->owner()->create(['manage_loyalty' => true]), ['ops']);
        $this->getJson('/api/v1/loyalty/settings')->assertOk()->assertJsonPath('data.loyalty.enabled', false);
    }

    public function test_staff_never_keep_the_permission(): void
    {
        $user = User::factory()->owner()->create(['manage_loyalty' => true]);
        $user->update(['role' => UserRole::Staff]);

        $this->assertFalse($user->fresh()->manage_loyalty);
        $this->assertFalse($user->fresh()->canManageLoyalty());
    }

    public function test_the_rule_is_saved_with_the_web_admin_s_limits(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(['manage_loyalty' => true]), ['ops']);
        $body = ['loyalty' => ['enabled' => true, 'earn' => ['amount' => 5, 'points' => 1], 'include_delivery' => false]];

        $this->putJson('/api/v1/loyalty/settings', $body)->assertOk()
            ->assertJsonPath('data.loyalty.enabled', true)
            ->assertJsonPath('example', '5.00 د.أ ← 1 نقطة · 9.60 د.أ ← 1 نقطة · 12.50 د.أ ← 2 نقطة · 30.00 د.أ ← 6 نقطة');

        $body['loyalty']['earn']['amount'] = 0;
        $this->putJson('/api/v1/loyalty/settings', $body)->assertJsonValidationErrors('loyalty.earn.amount');
        $this->assertTrue((bool) config('shop.loyalty.enabled'));
    }

    public function test_rewards_are_created_ordered_stopped_and_only_unused_ones_deleted(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(['manage_loyalty' => true]), ['ops']);
        $coffee = Product::factory()->create();

        $discount = $this->postJson('/api/v1/loyalty/rewards', ['type' => 'discount', 'points' => 20, 'name_ar' => 'خصم', 'discount_jod' => 1.5])
            ->assertCreated()->assertJsonPath('data.discount_jod', 1.5)->json('data.id');
        $free = $this->postJson('/api/v1/loyalty/rewards', ['type' => 'free_item', 'points' => 30, 'name_ar' => 'قهوة', 'product_id' => $coffee->id, 'discount_jod' => 9])
            ->assertCreated()->assertJsonPath('data.discount_jod', null)->json('data.id');

        // Free delivery is refused while home delivery is off (BRIEF 8.2); a hidden item cannot be given away
        $this->postJson('/api/v1/loyalty/rewards', ['type' => 'free_delivery', 'points' => 5, 'name_ar' => 'توصيل'])->assertJsonValidationErrors('type');
        $hidden = Product::factory()->unlisted()->create();
        $this->postJson('/api/v1/loyalty/rewards', ['type' => 'free_item', 'points' => 5, 'name_ar' => 'x', 'product_id' => $hidden->id])->assertJsonValidationErrors('product_id');

        $this->putJson('/api/v1/loyalty/rewards/order', ['ids' => [$free, $discount]])->assertOk()->assertJsonPath('data.0.id', $free);
        $this->putJson("/api/v1/loyalty/rewards/{$discount}/active", ['active' => false])->assertOk()->assertJsonPath('data.active', false);

        // Used on an order: stopped, never deleted
        $customer = Customer::factory()->create();
        ShopSettings::set('loyalty.enabled', true);
        Points::adjust($customer, 30, 'Test', User::first(), (string) Str::uuid());
        app(Cart::class)->add(Product::factory()->create(['price' => 3])->id);
        app(PlaceOrder::class)->handle($customer, OrderChannel::Pickup, PaymentMethod::Cash, reward: LoyaltyReward::find($free));

        $this->deleteJson("/api/v1/loyalty/rewards/{$free}")->assertStatus(409);
        $this->deleteJson("/api/v1/loyalty/rewards/{$discount}")->assertNoContent();
    }

    public function test_a_manual_change_needs_a_reason_and_counts_once(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(['manage_loyalty' => true]), ['ops']);
        $customer = Customer::factory()->create();
        $key = (string) Str::uuid();

        $this->postJson("/api/v1/customers/{$customer->id}/loyalty/adjust", ['points' => 5, 'key' => $key])->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/customers/{$customer->id}/loyalty/adjust", ['points' => 5, 'reason' => 'Gift', 'key' => $key])->assertOk();
        $this->postJson("/api/v1/customers/{$customer->id}/loyalty/adjust", ['points' => 5, 'reason' => 'Gift', 'key' => $key])
            ->assertOk()->assertJsonPath('data.balance', 5)->assertJsonPath('data.history.0.reason', 'Gift')->assertJsonCount(1, 'data.history');

        $this->postJson("/api/v1/customers/{$customer->id}/loyalty/adjust", ['points' => -9, 'reason' => 'x', 'key' => (string) Str::uuid()])
            ->assertJsonValidationErrors('points');
    }

    public function test_orders_carry_points_and_the_reward_and_keep_their_old_fields(): void
    {
        ShopSettings::set('loyalty.enabled', true);
        $owner = User::factory()->owner()->create();
        $customer = Customer::factory()->create();
        Points::adjust($customer, 10, 'Test', $owner, (string) Str::uuid());
        $reward = LoyaltyReward::factory()->create(['points' => 10, 'discount_fils' => 1000, 'name_ar' => 'خصم دينار']);
        app(Cart::class)->add(Product::factory()->create(['price' => 12.5])->id);
        $order = app(PlaceOrder::class)->handle($customer, OrderChannel::Pickup, PaymentMethod::Cash, reward: $reward);

        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $this->getJson("/api/v1/orders/{$order->reference}")->assertOk()
            ->assertJsonPath('data.totals.discount', 1)
            ->assertJsonPath('data.totals.total', 11.5)
            ->assertJsonPath('data.loyalty.points', 2)
            ->assertJsonPath('data.loyalty.state', 'pending')
            ->assertJsonPath('data.loyalty.reward.name', 'خصم دينار')
            ->assertJsonPath('data.loyalty.reward.points', 10);
    }
}
