<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\LoyaltySettings;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\LoyaltyRewards\Pages\ManageLoyaltyRewards;
use App\Models\Customer;
use App\Models\LoyaltyReward;
use App\Models\Order;
use App\Models\Product;
use App\Shop\Loyalty\Points;
use Livewire\Livewire;

/**
 * The web admin's loyalty pages (FEATURE-REVIEW item 13): the rule with its live example, rewards, and manual
 * changes on the customer page, all for an owner with the "manage loyalty" permission only.
 */
class LoyaltyAdminTest extends AdminTestCase
{
    public function test_the_rule_is_saved_and_the_example_follows_it(): void
    {
        $this->asOwner(['manage_loyalty' => true]);

        $this->assertSame('5.00 د.أ ← 1 نقطة · 9.60 د.أ ← 1 نقطة · 12.50 د.أ ← 2 نقطة · 30.00 د.أ ← 6 نقطة', LoyaltySettings::example(5, 1));

        Livewire::test(LoyaltySettings::class)
            ->set('data.loyalty.enabled', true)
            ->set('data.loyalty.earn.amount', 2.5)
            ->set('data.loyalty.earn.points', 1)
            ->assertSee('12.50 د.أ ← 5 نقطة')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue((bool) config('shop.loyalty.enabled'));
        $this->assertEquals(2.5, config('shop.loyalty.earn.amount'));
    }

    public function test_a_reward_is_created_with_its_discount_in_fils(): void
    {
        $this->asOwner(['manage_loyalty' => true]);

        Livewire::test(ManageLoyaltyRewards::class)
            ->callAction('create', data: ['type' => 'discount', 'points' => 20, 'name_ar' => 'خصم', 'discount_fils' => '1.50', 'active' => true])
            ->assertHasNoActionErrors();

        $this->assertSame(1500, LoyaltyReward::first()->discount_fils);
        $this->assertNull(LoyaltyReward::first()->product_id);
    }

    public function test_manual_changes_are_for_the_permission_only_and_need_a_reason(): void
    {
        $customer = Customer::factory()->create();

        $this->asOwner();
        Livewire::test(ViewCustomer::class, ['record' => $customer->id])->assertActionHidden('adjustPoints');

        $owner = $this->asOwner(['manage_loyalty' => true]);
        Livewire::test(ViewCustomer::class, ['record' => $customer->id])
            ->callAction('adjustPoints', data: ['points' => 5, 'reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);
        Livewire::test(ViewCustomer::class, ['record' => $customer->id])
            ->callAction('adjustPoints', data: ['points' => 5, 'reason' => 'Welcome'])
            ->assertHasNoActionErrors();

        $this->assertSame(5, Points::balance($customer));
        $this->assertSame($owner->id, $customer->loyaltyEntries()->first()->user_id);
    }

    public function test_a_used_reward_cannot_be_deleted(): void
    {
        $owner = $this->asOwner(['manage_loyalty' => true]);
        $reward = LoyaltyReward::factory()->freeItem(Product::factory()->create())->create();
        $this->assertTrue($owner->can('delete', $reward));

        Order::factory()->create(['reward_id' => $reward->id]);
        $this->assertFalse($owner->can('delete', $reward));
    }
}
