<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

class TeamAdminTest extends AdminTestCase
{
    public function test_the_owner_creates_a_staff_account_that_signs_in(): void
    {
        $this->asOwner();

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: ['name' => 'Sara', 'email' => 'sara@theline.test', 'role' => 'staff', 'locale' => 'ar', 'password' => 'short'])
            ->assertHasActionErrors(['password' => 'min']);

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: ['name' => 'Sara', 'email' => 'sara@theline.test', 'role' => 'staff', 'locale' => 'ar', 'password' => 'long-enough-password'])
            ->assertHasNoActionErrors();

        $sara = User::where('email', 'sara@theline.test')->sole();
        $this->assertSame(UserRole::Staff, $sara->role);
        $this->assertTrue(Hash::check('long-enough-password', $sara->password));
    }

    public function test_editing_without_a_password_keeps_it(): void
    {
        $this->asOwner();
        $staff = User::factory()->staff()->create();

        Livewire::test(ManageUsers::class)
            ->callAction(TestAction::make('edit')->table($staff), data: ['name' => 'New name', 'password' => ''])
            ->assertHasNoActionErrors();

        $this->assertSame('New name', $staff->fresh()->name);
        $this->assertTrue(Hash::check('password', $staff->fresh()->password));
    }

    public function test_nobody_locks_the_shop_out(): void
    {
        $owner = $this->asOwner();
        $staff = User::factory()->staff()->create();

        $this->assertFalse($owner->can('delete', $owner));
        $this->assertTrue($owner->can('delete', $staff));
        $this->assertFalse($staff->can('delete', $staff));

        Livewire::test(ManageUsers::class)
            ->mountAction(TestAction::make('edit')->table($owner))
            ->assertActionDataSet(['role' => UserRole::Owner]);

        $second = User::factory()->owner()->create();
        $this->assertTrue($owner->can('delete', $second));
        $second->delete();
        $this->assertFalse($owner->can('delete', $owner));
    }

    public function test_customer_accounts_are_not_listed_as_team(): void
    {
        $this->asOwner();
        $nobody = User::factory()->create();

        Livewire::test(ManageUsers::class)->assertCanNotSeeTableRecords([$nobody]);
    }

    public function test_customers_list_their_orders_total(): void
    {
        $this->asOwner();
        $customer = Customer::factory()->create(['name' => 'Lina']);
        Order::factory()->for($customer)->count(2)->create(['total' => 5]);

        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords([$customer])
            ->assertSee('10.00');
    }

    public function test_contact_messages_are_marked_read(): void
    {
        $this->asOwner();
        $message = ContactMessage::create(['first_name' => 'Ali', 'last_name' => 'K', 'email' => 'ali@example.com', 'message' => 'Do you cater?', 'locale' => 'ar']);

        Livewire::test(ManageContactMessages::class)
            ->assertCanSeeTableRecords([$message])
            ->callAction(TestAction::make('markRead')->table($message));

        $this->assertNotNull($message->fresh()->read_at);
    }
}
