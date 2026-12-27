<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Customers (the web admin's list and view): name, phone, order count, total and last order. Read only, as on the
 * web. Owner only (route middleware).
 */
class CustomerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:60']]);
        $search = trim((string) ($data['search'] ?? ''));

        $customers = Customer::query()
            ->withCount('orders')->withSum('orders', 'total')->withMax('orders', 'created_at')
            ->when($search !== '', fn (Builder $query): Builder => $query->where(
                fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")
            ))
            ->orderByDesc('orders_max_created_at')->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return JsonResource::collection($customers->through(fn (Customer $customer): array => $this->row($customer)));
    }

    /**
     * One customer with their last 20 orders.
     */
    public function show(Customer $customer): JsonResponse
    {
        $customer->loadCount('orders')->loadSum('orders', 'total')->loadMax('orders', 'created_at');

        return response()->json([
            'data' => [
                ...$this->row($customer),
                'orders' => OrderResource::collection($customer->orders()->with(['lines', 'salesUnit'])->latest('id')->limit(20)->get()),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'orders_count' => (int) $customer->orders_count,
            'orders_total' => round((float) $customer->orders_sum_total, 2),
            'last_order_at' => $customer->orders_max_created_at ? Carbon::parse($customer->orders_max_created_at)->toIso8601String() : null,
            'since' => $customer->created_at?->toDateString(),
        ];
    }
}
