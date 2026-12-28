<?php

namespace App\Http\Controllers;

use App\Shop\CustomerSession;
use Illuminate\Contracts\View\View;

/**
 * "My orders": the signed-in customer's orders, newest first, as on the platform's customer profile.
 */
class OrderController extends Controller
{
    public function index(): View
    {
        $customer = CustomerSession::current();

        return view('pages.orders', [
            'customer' => $customer,
            'orders' => $customer?->orders()->withSum('lines', 'qty')->withExists('rating')->latest('id')->limit(50)->get() ?? collect(),
            'title' => __('orders.mine'),
            'page' => 'orders',
        ]);
    }
}
