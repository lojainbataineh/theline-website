<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\WaiterCallResource;
use App\Models\WaiterCall;
use App\Shop\LiveOrders;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * "Call the waiter" from table sessions: open calls and "done".
 */
class WaiterCallController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return WaiterCallResource::collection(WaiterCall::waiting()->with('salesUnit')->latest('id')->get());
    }

    public function handle(Request $request, WaiterCall $waiterCall): Response
    {
        LiveOrders::handleCall($waiterCall, $request->user());

        return response()->noContent();
    }
}
