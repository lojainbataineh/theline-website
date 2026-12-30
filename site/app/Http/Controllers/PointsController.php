<?php

namespace App\Http\Controllers;

use App\Models\LoyaltyReward;
use App\Shop\CustomerSession;
use App\Shop\Loyalty\Fils;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\Redeem;
use App\Shop\Loyalty\Rule;
use App\Shop\Money;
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
            'next' => $customer && Redeem::rewardsEnabled() ? Points::nextReward($balance) : null,
            'redeem' => $customer && Redeem::enabled() ? self::redeemLines($balance) : null,
            'rewards' => ! Redeem::rewardsEnabled() ? collect() : LoyaltyReward::query()->offered()->with('product')->get()
                ->filter(fn (LoyaltyReward $reward): bool => $reward->type->value !== 'free_delivery' || config('shop.delivery.enabled'))->values(),
            'entries' => $customer ? $customer->loyaltyEntries()->with('order:id,number,reference')->latest('id')->limit(50)->get() : collect(),
            'title' => __('loyalty.title'),
            'page' => 'points',
        ]);
    }

    /**
     * «تبديل النقاط» on "نقاطي": what the balance gives now ("رصيدك 20 نقطة = خصم 5.00 د.أ") and the points left to
     * the next discount.
     *
     * @return array{worth: string|null, left: string|null}
     */
    public static function redeemLines(int $balance, ?string $locale = null): array
    {
        $rule = Redeem::current();
        $worth = $rule->worth($balance);
        $what = null;
        if ($worth) {
            $what = $worth['step'] && $worth['step']['kind'] === 'percent'
                ? __('loyalty.redeem.percent_off', ['p' => $worth['step']['percent']], $locale).($worth['step']['max_fils'] !== null ? ' '.__('loyalty.redeem.up_to', ['v' => Money::format(Fils::toJod($worth['step']['max_fils']), $locale)], $locale) : '')
                : __('loyalty.redeem.amount_off', ['v' => Money::format(Fils::toJod((int) $worth['discount_fils']), $locale)], $locale);
        }
        $left = $rule->leftToNext($balance);

        return [
            'worth' => $worth ? __('loyalty.redeem.worth', ['n' => $worth['step'] ? $worth['step']['points'] : $balance, 'what' => $what], $locale) : null,
            'left' => $left ? __('loyalty.redeem.left', ['n' => $left], $locale) : null,
        ];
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
