<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Filament\Widgets\Reports\SalesSummary;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use App\Shop\SalesReport;
use Livewire\Livewire;

class ReportsTest extends AdminTestCase
{
    public function test_sales_leave_out_cancelled_orders_and_other_periods(): void
    {
        Order::factory()->create(['total' => 10, 'created_at' => now()->subDays(2)]);
        Order::factory()->delivery(4, 2)->create(['total' => 6, 'created_at' => now()->subDay()]);
        Order::factory()->status(OrderStatus::Cancelled)->create(['total' => 50]);
        Order::factory()->create(['total' => 99, 'created_at' => now()->subDays(40)]);

        $summary = (new SalesReport)->summary();

        $this->assertSame(2, $summary['orders']);
        $this->assertSame(16.0, $summary['sales']);
        $this->assertSame(8.0, $summary['average']);
        $this->assertSame(2.0, $summary['delivery_fees']);
        $this->assertSame(1, $summary['cancelled']);
        $this->assertNull($summary['margin']);

        $daily = (new SalesReport)->daily();
        $this->assertCount(30, $daily);
        $this->assertSame(10.0, $daily[now()->subDays(2)->toDateString()]);
        $this->assertSame(0.0, $daily[now()->toDateString()]);

        $this->assertSame(6.0, (new SalesReport)->byChannel()[OrderChannel::Delivery->value]['sales']);
    }

    public function test_margin_and_top_products_use_the_cost_price(): void
    {
        $latte = Product::factory()->create(['cost_price' => 2]);
        $fries = Product::factory()->create(['cost_price' => null]);
        $order = Order::factory()->create();
        OrderLine::factory()->for($order)->create(['product_id' => $latte->id, 'name_ar' => 'لاتيه', 'qty' => 3, 'total' => 15]);
        OrderLine::factory()->for($order)->create(['product_id' => $fries->id, 'name_ar' => 'بطاطا', 'qty' => 1, 'total' => 2]);

        $report = new SalesReport;
        $summary = $report->summary();

        $this->assertSame(9.0, $summary['margin']);
        $this->assertSame(1, $summary['costed_products']);
        $this->assertSame(2, $summary['sold_products']);
        $this->assertSame(['name' => 'لاتيه', 'qty' => 3, 'sales' => 15.0, 'margin' => 9.0], array_values($report->topProducts())[0]);
        $this->assertNull(array_values($report->topProducts())[1]['margin']);
    }

    public function test_the_report_follows_the_chosen_period(): void
    {
        $this->asOwner();
        Order::factory()->create(['total' => 7, 'created_at' => '2026-11-10 12:00:00']);
        Order::factory()->create(['total' => 3, 'created_at' => '2026-12-01 12:00:00']);

        Livewire::test(SalesSummary::class, ['pageFilters' => ['from' => '2026-11-01', 'until' => '2026-11-30']])
            ->assertSee('7.00')
            ->assertDontSee('10.00');
    }

    public function test_staff_cannot_see_reports(): void
    {
        $this->asStaff();

        $this->assertFalse(SalesSummary::canView());
        $this->get('/admin/reports')->assertForbidden();
    }
}
