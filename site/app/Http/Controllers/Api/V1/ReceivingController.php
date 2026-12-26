<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shop\ShopStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The old "receiving orders" switch, kept for app builds installed before the shop status: on means open (a busy
 * shop stays busy), off means paused. New builds use /settings/status.
 */
class ReceivingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['receiving' => ShopStatus::current()->acceptsOrders()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['receiving' => ['required', 'boolean']]);
        $current = ShopStatus::current();

        if ((bool) $data['receiving'] !== $current->acceptsOrders()) {
            $user = $request->user();
            ShopStatus::change(ShopStatus::fromReceiving((bool) $data['receiving']), $user instanceof User ? $user : null, 'api');
        }

        return $this->show();
    }
}
