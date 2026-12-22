<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    public function accept(Request $request, Order $order): JsonResponse
    {
        return $this->move($request, $order, OrderStatus::Confirmed);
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

    private function move(Request $request, Order $order, OrderStatus $to, ?string $reason = null): JsonResponse
    {
        try {
            $order->moveTo($to, $request->user(), $reason);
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
