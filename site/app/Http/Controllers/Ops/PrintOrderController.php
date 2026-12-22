<?php

namespace App\Http\Controllers\Ops;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;

/**
 * A plain page of one order for the kitchen or receipt printer (platform "Print" on the order detail).
 */
class PrintOrderController extends Controller
{
    public function __invoke(Order $order): View
    {
        return view('ops.print', ['order' => $order->load(['lines', 'salesUnit'])]);
    }
}
