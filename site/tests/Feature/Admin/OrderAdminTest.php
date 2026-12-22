<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\SalesUnit;
use App\Models\User;
use App\Shop\OrdersCsv;
use Livewire\Livewire;

class OrderAdminTest extends AdminTestCase
{
    public function test_the_list_opens_on_open_orders_and_searches_and_filters(): void
    {
        $this->asStaff();
        $unit = SalesUnit::factory()->create(['number' => 12]);
        $table = Order::factory()->atTable($unit)->create(['number' => 1001]);
        $delivery = Order::factory()->delivery()->status(OrderStatus::Processing)->create(['number' => 1002]);
        $done = Order::factory()->status(OrderStatus::Completed)->create(['number' => 1003]);
        $mine = Order::factory()->for(Customer::factory()->create(['phone' => '0790001111']))->create(['number' => 1004]);

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords([$table, $delivery, $mine])
            ->assertCanNotSeeTableRecords([$done])
            ->searchTable('0790001111')
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$table, $delivery]);

        Livewire::test(ListOrders::class)
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$done])
            ->filterTable('status', [OrderStatus::Processing->value])
            ->assertCanSeeTableRecords([$delivery])
            ->assertCanNotSeeTableRecords([$table, $done]);

        Livewire::test(ListOrders::class)
            ->filterTable('sales_unit_id', $unit->id)
            ->assertCanSeeTableRecords([$table])
            ->assertCanNotSeeTableRecords([$delivery, $mine]);
    }

    public function test_the_cliq_tab_lists_receipts_to_review(): void
    {
        $this->asStaff();
        $waiting = Order::factory()->cliq()->create();
        $cash = Order::factory()->create();

        Livewire::test(ListOrders::class)->set('activeTab', 'cliq')
            ->assertCanSeeTableRecords([$waiting])
            ->assertCanNotSeeTableRecords([$cash]);
    }

    public function test_staff_accept_move_on_and_cancel_from_the_order_page(): void
    {
        $staff = $this->asStaff(['name' => 'Rami']);
        $order = Order::factory()->delivery()->create();

        $page = Livewire::test(ViewOrder::class, ['record' => $order->reference])
            ->assertActionVisible('accept')
            ->assertActionHidden('advance')
            ->callAction('accept');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame($staff->id, $order->statusChanges()->latest('id')->first()->user_id);

        $page->assertActionHidden('accept')->callAction('advance')->callAction('advance')->callAction('advance');
        $this->assertSame(OrderStatus::OnTheWay, $order->fresh()->status);

        $page->callAction('cancel', data: ['reason' => ''])->assertHasActionErrors(['reason' => 'required']);
        $this->assertSame(OrderStatus::OnTheWay, $order->fresh()->status);

        Livewire::test(ViewOrder::class, ['record' => $order->reference])
            ->callAction('cancel', data: ['reason' => 'Customer not answering'])
            ->assertHasNoActionErrors();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('Customer not answering', $order->fresh()->cancelReason());

        Livewire::test(ViewOrder::class, ['record' => $order->reference])
            ->assertActionHidden('accept')->assertActionHidden('advance')->assertActionHidden('cancel')
            ->assertSee('Customer not answering');
    }

    public function test_a_stale_move_changes_nothing(): void
    {
        $this->asStaff();
        $order = Order::factory()->create();
        $page = Livewire::test(ViewOrder::class, ['record' => $order->reference]);

        // Accepted on another device: the page reloads the order, so the button is gone and nothing changes
        $order->moveTo(OrderStatus::Confirmed);
        $page->callAction('accept');

        $this->assertSame(1, $order->statusChanges()->count());
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_a_cliq_payment_is_confirmed_with_the_transfer_reference(): void
    {
        $staff = $this->asStaff();
        $order = Order::factory()->cliq()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->reference])
            ->assertActionVisible('confirmPayment')
            ->callAction('confirmPayment', data: ['reference' => ''])
            ->assertHasActionErrors(['reference' => 'required']);
        $this->assertSame(PaymentStatus::AwaitingReview, $order->fresh()->payment_status);

        Livewire::test(ViewOrder::class, ['record' => $order->reference])
            ->callAction('confirmPayment', data: ['reference' => 'CLQ-889911'])
            ->assertHasNoActionErrors()
            ->assertActionHidden('confirmPayment')
            ->assertActionHidden('rejectPayment');

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('CLQ-889911', $order->payment_reference);
        $this->assertSame($staff->id, $order->payment_reviewed_by);
    }

    public function test_a_rejected_cliq_payment_shows_the_reason_to_the_customer(): void
    {
        $this->asStaff();
        $order = Order::factory()->cliq()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->reference])
            ->callAction('rejectPayment', data: ['reason' => 'No transfer arrived'])
            ->assertHasNoActionErrors();

        $this->assertSame(PaymentStatus::Rejected, $order->fresh()->payment_status);

        auth()->logout();
        $this->withSession(['customer_id' => $order->customer_id])->get(route('orders.show', $order))
            ->assertSee(__('orders.payment_status.rejected'))
            ->assertSee('No transfer arrived');
    }

    public function test_cash_orders_have_no_cliq_review(): void
    {
        $this->asStaff();
        $order = Order::factory()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->reference])
            ->assertActionHidden('confirmPayment')
            ->assertActionHidden('rejectPayment');
    }

    public function test_orders_are_never_edited_or_deleted_here(): void
    {
        $staff = $this->asStaff();
        $order = Order::factory()->create();
        $owner = User::factory()->owner()->create();

        foreach ([$staff, $owner] as $user) {
            $this->assertFalse($user->can('update', $order));
            $this->assertFalse($user->can('delete', $order));
            $this->assertFalse($user->can('create', Order::class));
        }
        $this->get('/admin/orders/create')->assertNotFound();
    }

    public function test_the_csv_export_has_the_items_and_arabic(): void
    {
        $this->asStaff();
        $order = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 3]))->create(['number' => 1007, 'notes' => 'سكر خفيف']);
        OrderLine::factory()->for($order)->create([
            'qty' => 2, 'name_ar' => 'لاتيه', 'note' => 'extra hot',
            'options' => [['group_ar' => 'إضافات', 'group_en' => "Extra's", 'name_ar' => 'كراميل', 'name_en' => 'Caramel', 'price' => 0]],
        ]);

        Livewire::test(ListOrders::class)->callAction('export')->assertFileDownloaded();

        ob_start();
        OrdersCsv::download(Order::query())->sendContent();
        $csv = ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('1007', $csv);
        $this->assertStringContainsString('2× لاتيه (كراميل) — extra hot', $csv);
        $this->assertStringContainsString('طاولة 3 (#3)', $csv);
        $this->assertStringContainsString('سكر خفيف', $csv);
    }

    public function test_the_print_page_is_for_the_team(): void
    {
        $order = Order::factory()->delivery(6, 3)->create(['number' => 1010]);
        OrderLine::factory()->for($order)->create(['name_ar' => 'موهيتو فراولة']);

        $this->get(route('ops.print', $order))->assertRedirect(route('ops.login'));

        $this->asStaff();
        $this->get(route('ops.print', $order))->assertOk()->assertSee('#1010')->assertSee('موهيتو فراولة')->assertSee('window.print()', false);
    }
}
