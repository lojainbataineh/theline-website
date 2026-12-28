<?php

namespace App\Shop;

use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

/**
 * "Order again" (FEATURE-REVIEW item 10): puts an ended order's items back in the cart at today's prices. It never
 * places the order. An item that is gone, unavailable, or whose options no longer fit is left out and named; an item
 * whose price changed is added and named. Lines keep their option ids from now on (PlaceOrder); older orders are
 * matched by option name.
 */
class OrderAgain
{
    public function __construct(private Cart $cart) {}

    /**
     * @return array{added: int, missing: list<string>, changed: list<string>}
     */
    public function fill(Order $order): array
    {
        $result = ['added' => 0, 'missing' => [], 'changed' => []];

        foreach ($order->lines as $line) {
            $name = $line->tr('name');
            $product = $line->product_id ? Product::with('optionGroups.values')->find($line->product_id) : null;

            if (! $product || ! $product->isOrderable()) {
                $result['missing'][] = $name;

                continue;
            }

            try {
                $added = $this->cart->add($product->id, (int) $line->qty, $this->valueIds($product, $line), (string) ($line->note ?? ''));
            } catch (ValidationException) {
                $result['missing'][] = $name;

                continue;
            }

            $result['added']++;
            if (abs($added->unitPrice() - (float) $line->unit_price) >= 0.005) {
                $result['changed'][] = $name;
            }
        }

        return $result;
    }

    /** @return list<int> */
    private function valueIds(Product $product, OrderLine $line): array
    {
        $ids = [];

        foreach ($line->options ?? [] as $option) {
            foreach ($product->optionGroups as $group) {
                $value = isset($option['id'])
                    ? $group->values->firstWhere('id', (int) $option['id'])
                    : ($group->name_ar === ($option['group_ar'] ?? null) ? $group->values->firstWhere('name_ar', $option['name_ar'] ?? null) : null);

                if ($value) {
                    $ids[] = $value->id;

                    continue 2;
                }
            }
        }

        return $ids;
    }
}
