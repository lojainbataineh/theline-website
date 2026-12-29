<?php

namespace App\Http\Controllers;

use App\Models\LoyaltyReward;
use App\Shop\CustomerSession;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\Rule;
use Illuminate\Contracts\View\View;

/**
 * "نقاطي" (FEATURE-REVIEW item 13): the signed-in customer's balance, pending points, rewards with a bar to the next
 * one, and history; the points terms. Points belong to the customer account of the phone number.
 */
class PointsController extends Controller
{
    public function index(): View
    {
        $customer = CustomerSession::current();
        $balance = $customer ? Points::balance($customer) : 0;

        return view('pages.points', [
            'on' => Rule::enabled(),
            'rule' => Rule::current(),
            'customer' => $customer,
            'balance' => $balance,
            'pending' => $customer ? Points::pending($customer) : 0,
            'next' => $customer ? Points::nextReward($balance) : null,
            'rewards' => LoyaltyReward::query()->offered()->with('product')->get()
                ->filter(fn (LoyaltyReward $reward): bool => $reward->type->value !== 'free_delivery' || config('shop.delivery.enabled'))->values(),
            'entries' => $customer ? $customer->loyaltyEntries()->with('order:id,number,reference')->latest('id')->limit(50)->get() : collect(),
            'title' => __('loyalty.title'),
            'page' => 'points',
        ]);
    }

    public function terms(): View
    {
        return view('pages.points-terms', [
            'rule' => Rule::current(),
            'title' => __('loyalty.terms.title'),
            'page' => 'points-terms',
        ]);
    }
}
