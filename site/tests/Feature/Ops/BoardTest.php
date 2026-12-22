<?php

namespace Tests\Feature\Ops;

use App\Enums\OrderStatus;
use App\Livewire\Ops\Board;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\SalesUnit;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\ShopSettings;
use Database\Seeders\SalesUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_team_sign_in(): void
    {
        $this->get('/ops')->assertRedirect('/ops/login');
        $this->get('/ops/qr')->assertRedirect('/ops/login');
    }

    public function test_customers_accounts_without_the_team_flag_are_refused(): void
    {
        $this->actingAs(User::factory()->create())->get('/ops')->assertForbidden();
    }

    public function test_the_team_signs_in_with_email_and_password(): void
    {
        $team = User::factory()->staff()->create(['email' => 'team@theline.test']);

        $this->post('/ops/login', ['email' => 'team@theline.test', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/ops/login', ['email' => 'team@theline.test', 'password' => 'password'])->assertRedirect('/ops');
        $this->assertAuthenticatedAs($team);

        $this->get('/ops')->assertOk()->assertSee(__('ops.title'));
    }

    public function test_new_orders_show_with_their_items(): void
    {
        $order = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 12]), people: 2)->create(['number' => 1001, 'notes' => 'No ice']);
        OrderLine::factory()->for($order)->create([
            'qty' => 2,
            'name_ar' => 'موهيتو بلو',
            'options' => [['group_ar' => 'السكر', 'group_en' => 'Sugar', 'name_ar' => 'سكر خفيف', 'name_en' => 'Light sugar', 'price' => 0]],
            'note' => 'Extra mint',
        ]);

        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)
            ->assertSee('#1001')
            ->assertSee('طاولة 12 (#12)')
            ->assertSee(__('ops.people').': 2')
            ->assertSee('موهيتو بلو')
            ->assertSee('سكر خفيف')
            ->assertSee('Extra mint')
            ->assertSee('No ice')
            ->assertSeeHtml('data-ring="1"')
            ->assertSee(__('ops.accept'));
    }

    public function test_accept_confirms_and_status_buttons_move_the_order_on(): void
    {
        $team = User::factory()->staff()->create();
        $order = Order::factory()->create();
        $this->actingAs($team);

        $board = Livewire::test(Board::class)->call('accept', $order->id);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame($team->id, $order->statusChanges()->latest('id')->first()->user_id);

        $board->assertSee(__('ops.next.processing'))
            ->call('advance', $order->id)
            ->call('advance', $order->id)
            ->call('advance', $order->id);

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $board->assertDontSee('#'.$order->number);
    }

    public function test_a_second_tap_on_an_accepted_order_changes_nothing(): void
    {
        $order = Order::factory()->status(OrderStatus::Confirmed)->create();
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)->call('accept', $order->id)->assertSet('flash', __('ops.stale', ['n' => $order->number]));

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_cancel_asks_a_reason(): void
    {
        $order = Order::factory()->create();
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)
            ->call('openCancel', $order->id)
            ->call('confirmCancel')
            ->assertHasErrors('cancelReason')
            ->set('cancelReason', 'Out of milk')
            ->call('confirmCancel')
            ->assertHasNoErrors()
            ->assertSet('cancelId', null);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('Out of milk', $order->fresh()->cancelReason());
    }

    public function test_the_receiving_switch_closes_and_opens_ordering(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)->call('toggleReceiving')->assertSee(__('ops.receiving_off'));
        $this->assertFalse(ShopSettings::receivingOrders());

        Livewire::test(Board::class)->call('toggleReceiving')->assertSee(__('ops.receiving_on'));
        $this->assertTrue(ShopSettings::receivingOrders());
    }

    public function test_waiter_calls_show_until_done(): void
    {
        $call = WaiterCall::factory()->create(['sales_unit_id' => SalesUnit::factory()->create(['number' => 5])->id, 'note' => 'Bill please']);
        $team = User::factory()->staff()->create();
        $this->actingAs($team);

        Livewire::test(Board::class)
            ->assertSee('طاولة 5 (#5)')
            ->assertSee('Bill please')
            ->assertSeeHtml('data-ring="1"')
            ->call('handleCall', $call->id)
            ->assertDontSee('Bill please')
            ->assertSeeHtml('data-ring="0"');

        $this->assertSame($team->id, $call->fresh()->handled_by);
    }

    public function test_details_show_the_address_history_and_receipt(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('r.jpg')->store('receipts', 'local');
        $order = Order::factory()->delivery(6, 3)->create(['payment_method' => 'cliq', 'payment_status' => 'awaiting_review', 'receipt_path' => $path]);
        $order->statusChanges()->create(['to_status' => 'pending']);
        $team = User::factory()->staff()->create(['name' => 'Rami']);
        $this->actingAs($team);

        Livewire::test(Board::class)
            ->call('accept', $order->id)
            ->call('showDetails', $order->id)
            ->assertSee('Line Building')
            ->assertSee('6 كم')
            ->assertSee('Rami')
            ->assertSee(__('ops.receipt_open'))
            ->assertSee(__('ops.print'));

        $this->get(route('ops.receipt', $order))->assertOk();
        $this->post('/ops/logout');
        $this->get(route('ops.receipt', $order))->assertRedirect('/ops/login');
    }

    public function test_a_staff_account_opens_the_board_too(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/ops')->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get('/ops')->assertOk();
    }

    public function test_board_actions_refuse_non_team_accounts(): void
    {
        $order = Order::factory()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(Board::class)->assertForbidden();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_the_print_page_is_for_the_team_only(): void
    {
        $order = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 3]), people: 2)->create(['number' => 1007]);
        OrderLine::factory()->for($order)->create(['name_ar' => 'لاتيه']);

        $this->get(route('ops.print', $order))->assertRedirect('/ops/login');
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('ops.print', $order))
            ->assertOk()
            ->assertSee('#1007')
            ->assertSee('TABLE 3')
            ->assertSee('لاتيه')
            ->assertSee(__('orders.person_fee'))
            ->assertSee('max-width:80mm', false);
    }

    public function test_the_dev_team_sign_in_does_not_exist_outside_local_builds(): void
    {
        $this->post('/ops/dev-login')->assertNotFound();
        $this->get('/ops/login')->assertDontSee(__('ops.dev_login'));
    }

    public function test_the_qr_page_prints_every_active_unit_in_the_platform_link_format(): void
    {
        $this->seed(SalesUnitSeeder::class);
        SalesUnit::factory()->inactive()->create(['number' => 50]);
        $this->actingAs(User::factory()->owner()->create());

        $response = $this->get('/ops/qr')->assertOk();

        $this->assertSame(22, substr_count($response->getContent(), 'class="qr-card"'));
        $response->assertSee(url('/').'/?table=TABLE+1&amp;source=qr', false)
            ->assertSee(url('/').'/?table=TABLE+22&amp;source=qr', false)
            ->assertDontSee('TABLE 50')
            ->assertSee('<svg', false)
            ->assertSee(__('ops.qr_group.table'));

        $this->get('/ops/qr/'.SalesUnit::where('number', 7)->value('id').'.svg')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertDownload('theline-qr-table-7.svg');

        // Sales units are the owner's: staff get no QR page or file
        $this->actingAs(User::factory()->staff()->create());
        $this->get('/ops/qr')->assertForbidden();
        $this->get('/ops/qr/'.SalesUnit::where('number', 7)->value('id').'.svg')->assertForbidden();
    }
}
