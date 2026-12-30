<?php

namespace App\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Simple sales reports (platform: sales with estimated margin from cost price, customers, products) for a period.
 * Cancelled orders are left out of sales.
 */
final class SalesReport
{
    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $until;

    public function __construct(?string $from = null, ?string $until = null)
    {
        $this->until = ($until ? CarbonImmutable::parse($until) : CarbonImmutable::today())->endOfDay();
        $this->from = ($from ? CarbonImmutable::parse($from) : $this->until->subDays(29))->startOfDay();
    }

    /**
     * Orders in the period that count as sales.
     */
    public function orders(): Builder
    {
        return Order::query()
            ->whereBetween('orders.created_at', [$this->from, $this->until])
            ->where('orders.status', '!=', OrderStatus::Cancelled);
    }

    /**
     * Offer discounts (price before the offer − price paid, on paid lines) and reward discounts (what loyalty rewards
     * gave: JOD discounts, free items at their menu price, free delivery) are kept apart (FEATURE-REVIEW item 13).
     *
     * @return array{orders: int, sales: float, average: float, delivery_fees: float, person_fees: float, cancelled: int, margin: ?float, costed_products: int, sold_products: int, offer_discounts: float, reward_discounts: float, rewards_used: int, points_discounts: float, points_redeemed: int, points_orders: int}
     */
    public function summary(): array
    {
        $totals = $this->orders()->selectRaw('count(*) as orders, coalesce(sum(total), 0) as sales, coalesce(sum(delivery_fee), 0) as fees, coalesce(sum(person_fee), 0) as person_fees, coalesce(sum(reward_value), 0) as rewards, sum(case when reward_id is not null or reward is not null then 1 else 0 end) as rewards_used, coalesce(sum(points_discount), 0) as points_discounts, coalesce(sum(points_redeemed), 0) as points_redeemed, sum(case when points_redeemed > 0 then 1 else 0 end) as points_orders')->first();
        $orders = (int) $totals->orders;
        $sales = (float) $totals->sales;

        $lines = $this->lines()
            ->selectRaw('count(distinct order_lines.product_id) as sold')
            ->selectRaw('count(distinct case when products.cost_price is not null then order_lines.product_id end) as costed')
            ->selectRaw('sum(case when products.cost_price is not null then order_lines.total - order_lines.qty * products.cost_price end) as margin')
            ->selectRaw('coalesce(sum(case when order_lines.reward = 0 and order_lines.list_price is not null then (order_lines.list_price - order_lines.unit_price) * order_lines.qty end), 0) as offers')
            ->first();

        return [
            'orders' => $orders,
            'sales' => Money::round($sales),
            'average' => $orders > 0 ? Money::round($sales / $orders) : 0.0,
            'delivery_fees' => Money::round((float) $totals->fees),
            'person_fees' => Money::round((float) $totals->person_fees),
            'cancelled' => Order::whereBetween('created_at', [$this->from, $this->until])->where('status', OrderStatus::Cancelled)->count(),
            'margin' => $lines->margin === null ? null : Money::round((float) $lines->margin),
            'costed_products' => (int) $lines->costed,
            'sold_products' => (int) $lines->sold,
            'offer_discounts' => Money::round((float) $lines->offers),
            'reward_discounts' => Money::round((float) $totals->rewards),
            'rewards_used' => (int) $totals->rewards_used,
            // «تبديل النقاط», apart from offers and rewards
            'points_discounts' => Money::round((float) $totals->points_discounts),
            'points_redeemed' => (int) $totals->points_redeemed,
            'points_orders' => (int) $totals->points_orders,
        ];
    }

    /**
     * Sales per day for every day of the period, days without orders included.
     *
     * @return array<string, float>
     */
    public function daily(): array
    {
        $rows = $this->orders()
            ->selectRaw('date(created_at) as day, sum(total) as sales')
            ->groupBy('day')
            ->pluck('sales', 'day');

        $days = [];
        for ($day = $this->from; $day->lte($this->until); $day = $day->addDay()) {
            $days[$day->toDateString()] = Money::round((float) ($rows[$day->toDateString()] ?? 0));
        }

        return $days;
    }

    /**
     * @return array<string, array{name: string, qty: int, sales: float, margin: ?float}>
     */
    public function topProducts(int $limit = 10): array
    {
        $nameColumn = app()->getLocale() === 'en' ? 'order_lines.name_en' : 'order_lines.name_ar';

        return $this->lines()
            ->selectRaw('coalesce(order_lines.product_id, 0) as product_key')
            ->selectRaw("max({$nameColumn}) as name, sum(order_lines.qty) as qty, sum(order_lines.total) as sales")
            ->selectRaw('sum(case when products.cost_price is not null then order_lines.total - order_lines.qty * products.cost_price end) as margin')
            ->groupBy('product_key')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn ($row): array => ['p'.$row->product_key => [
                'name' => (string) $row->name,
                'qty' => (int) $row->qty,
                'sales' => Money::round((float) $row->sales),
                'margin' => $row->margin === null ? null : Money::round((float) $row->margin),
            ]])
            ->all();
    }

    /**
     * @return array<string, array{name: string, phone: string, orders: int, sales: float}>
     */
    public function topCustomers(int $limit = 10): array
    {
        return $this->orders()
            ->selectRaw('customer_id, max(customer_name) as name, max(customer_phone) as phone, count(*) as orders, sum(total) as sales')
            ->groupBy('customer_id')
            ->orderByDesc('sales')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn ($row): array => ['c'.$row->customer_id => [
                'name' => (string) $row->name,
                'phone' => (string) $row->phone,
                'orders' => (int) $row->orders,
                'sales' => Money::round((float) $row->sales),
            ]])
            ->all();
    }

    /**
     * @return array<string, array{name: string, orders: int, sales: float}>
     */
    public function byChannel(): array
    {
        $rows = $this->orders()
            ->selectRaw('channel, count(*) as orders, sum(total) as sales')
            ->groupBy('channel')
            ->get()
            ->keyBy('channel');

        return collect(OrderChannel::cases())->mapWithKeys(fn (OrderChannel $channel): array => [$channel->value => [
            'name' => $channel->label(),
            'orders' => (int) ($rows[$channel->value]->orders ?? 0),
            'sales' => Money::round((float) ($rows[$channel->value]->sales ?? 0)),
        ]])->all();
    }

    private function lines(): \Illuminate\Database\Query\Builder
    {
        return DB::table('order_lines')
            ->join('orders', 'orders.id', '=', 'order_lines.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_lines.product_id')
            ->whereBetween('orders.created_at', [$this->from, $this->until])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value);
    }
}
