<?php

namespace App\Http\Controllers;

use App\Shop\Cart;
use App\Shop\Money;
use App\Shop\TableSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The QR table session's people count for the per-person fee (platform ProductStoreState.setQrPersonCount, 1–99).
 * Asked once per scan in the QR pop-up and changeable from the checkout summary ("Edit").
 */
class TableSessionController extends Controller
{
    public function people(Request $request, Cart $cart): JsonResponse
    {
        $data = $request->validate(['people' => ['required', 'integer', 'min:1', 'max:'.config('shop.sales_units.max_people')]]);
        $session = TableSession::current();

        if (! $session || ! $session->chargesPerPerson()) {
            return response()->json(['message' => __('checkout.qr_expired')], 409);
        }

        $session = $session->withPeople((int) $data['people']);

        return response()->json($cart->state() + [
            'people' => $session->peopleCount(),
            'person_fee' => $session->personFee(),
            'person_fee_label' => Money::format($session->personFee()),
        ]);
    }
}
