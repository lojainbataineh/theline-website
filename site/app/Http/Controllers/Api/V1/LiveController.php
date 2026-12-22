<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Http\Resources\V1\WaiterCallResource;
use App\Shop\LiveOrders;
use App\Shop\ShopSettings;
use Illuminate\Http\JsonResponse;

/**
 * Everything the live screen of the app shows, in one call (the app asks every few seconds).
 */
class LiveController extends Controller
{
    public function __invoke(): JsonResponse
    {
        ['pending' => $pending, 'working' => $working, 'calls' => $calls] = LiveOrders::now();

        return response()->json([
            'receiving' => ShopSettings::receivingOrders(),
            'counts' => [
                'pending' => $pending->count(),
                'working' => $working->count(),
                'waiter_calls' => $calls->count(),
            ],
            'pending' => OrderResource::collection($pending),
            'working' => OrderResource::collection($working),
            'waiter_calls' => WaiterCallResource::collection($calls),
            'poll_seconds' => (int) config('shop.orders.board_poll_seconds'),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
