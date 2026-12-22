<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCartLineRequest;
use App\Shop\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The cart for the menu, the item sheet and the home-page story. Every answer carries the new cart state
 * (count, subtotal, quantity per item) so the page can update its steppers, header badge and cart bar.
 *
 * The cart is injected per action, not in the constructor: the router keeps controller instances, and a cart
 * resolved once would carry its lines into the next request on a long-running server.
 */
class CartController extends Controller
{
    public function show(Cart $cart): JsonResponse
    {
        return response()->json($cart->state());
    }

    public function store(AddCartLineRequest $request, Cart $cart): JsonResponse
    {
        $cart->add(
            productId: (int) $request->integer('product_id'),
            qty: (int) $request->input('qty', 1),
            valueIds: array_map('intval', $request->input('values', [])),
            note: (string) $request->input('note', ''),
        );

        return response()->json($cart->state() + ['message' => __('shop.added')], 201);
    }

    public function update(Request $request, Cart $cart, string $key): JsonResponse
    {
        $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);

        $cart->setQty($key, $request->integer('qty'));

        return response()->json($cart->state());
    }

    public function destroy(Cart $cart, string $key): JsonResponse
    {
        $cart->remove($key);

        return response()->json($cart->state());
    }

    /**
     * The menu card's "−".
     */
    public function decrement(Cart $cart, int $product): JsonResponse
    {
        $cart->decrementProduct($product);

        return response()->json($cart->state());
    }
}
