<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Shop\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The "receiving orders" switch: off closes ordering on the site.
 */
class ReceivingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['receiving' => ShopSettings::receivingOrders()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['receiving' => ['required', 'boolean']]);

        ShopSettings::set(ShopSettings::RECEIVING_ORDERS, (bool) $data['receiving']);

        return $this->show();
    }
}
