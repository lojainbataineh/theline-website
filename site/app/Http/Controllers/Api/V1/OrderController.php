<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Models\Order;
use App\Shop\OrderTimes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Order detail and the buttons of the live screen. Same rules as the web: Accept sets Confirmed, then one next
 * step at a time; Cancel needs a reason. A move that is no longer possible answers 409 with the fresh order.
 */
class OrderController extends Controller
{
    /**
     * Every order, newest first, 30 a page: the web admin's orders list with its filters (status, channel, payment
     * method, dates) and search (number, reference, customer name or phone). Staff may use it, as on the web.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::enum(OrderStatus::class)],
            'channel' => ['nullable', Rule::enum(OrderChannel::class)],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:60'],
        ]);
        $search = trim((string) ($data['search'] ?? ''));

        $orders = Order::with(['lines', 'salesUnit'])
            ->when($data['status'] ?? null, fn (Builder $query, array $statuses): Builder => $query->whereIn('status', $statuses))
            ->when($data['channel'] ?? null, fn (Builder $query, string $channel): Builder => $query->where('channel', $channel))
            ->when($data['payment_method'] ?? null, fn (Builder $query, string $method): Builder => $query->where('payment_method', $method))
            ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
            ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))
            ->when($search !== '', fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                $query->where('reference', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
                if (ctype_digit(ltrim($search, '#'))) {
                    $query->orWhere('number', (int) ltrim($search, '#'));
                }
            }))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    /**
     * Today's orders (shop time), newest first, every status, with the day's count and sales.
     */
    public function today(): JsonResponse
    {
        $orders = Order::with(['lines', 'salesUnit'])->where('created_at', '>=', today())->latest('id')->get();
        $kept = $orders->where('status', '!=', OrderStatus::Cancelled);

        return response()->json([
            'date' => today()->toDateString(),
            'summary' => [
                'orders' => $kept->count(),
                'cancelled' => $orders->count() - $kept->count(),
                'open' => $orders->filter(fn (Order $order): bool => $order->status->isOpen())->count(),
                'sales' => round((float) $kept->sum('total'), 2),
            ],
            'data' => OrderResource::collection($orders),
        ]);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($this->loaded($order));
    }

    /**
     * Accept, with the minutes the team chose (optional: without them the worked-out minutes are used, as older app
     * builds send nothing).
     */
    public function accept(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['minutes' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.OrderTimes::MAX]]);

        return $this->move($request, $order, OrderStatus::Confirmed, minutes: isset($data['minutes']) ? (int) $data['minutes'] : null);
    }

    /**
     * −5 / +5 on an accepted order: moves the promised time and writes it into the history (protocol Step 10, item 12).
     */
    public function time(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['change' => ['required', 'integer', Rule::in([-OrderTimes::STEP, OrderTimes::STEP])]]);

        if (! $order->shiftTime((int) $data['change'], $request->user())) {
            return response()->json([
                'message' => __('admin.order.stale', ['n' => $order->number]),
                'order' => new OrderResource($this->loaded($order->refresh())),
            ], 409);
        }

        return (new OrderResource($this->loaded($order)))->response();
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:300']]);

        return $this->move($request, $order, OrderStatus::Cancelled, trim($data['reason']));
    }

    public function status(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)->except([OrderStatus::Pending, OrderStatus::Cancelled])],
        ]);

        return $this->move($request, $order, OrderStatus::from($data['status']));
    }

    public function receipt(Order $order): StreamedResponse
    {
        abort_unless($order->receipt_path && Storage::disk('local')->exists($order->receipt_path), 404);

        return Storage::disk('local')->response($order->receipt_path);
    }

    private function move(Request $request, Order $order, OrderStatus $to, ?string $reason = null, ?int $minutes = null): JsonResponse
    {
        try {
            $order->moveTo($to, $request->user(), $reason, $minutes);
        } catch (InvalidArgumentException) {
            return response()->json([
                'message' => __('admin.order.stale', ['n' => $order->number]),
                'order' => new OrderResource($this->loaded($order->refresh())),
            ], 409);
        }

        return (new OrderResource($this->loaded($order)))->response();
    }

    private function loaded(Order $order): Order
    {
        return $order->load(['lines', 'salesUnit', 'statusChanges.user']);
    }
}
