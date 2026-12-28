<?php

namespace App\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Order;
use App\Shop\Push\StaffPush;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves the cart as an order, the way Baianati Platform saves it: lines with their options and notes as priced now,
 * the channel (delivery with its address and band fee, pickup, a table as pickup + table + sales unit, or a street
 * unit with the car), the per-person fee of a QR table order, totals, payment method and the CliQ receipt (private
 * disk). The order starts as Pending, the first entry of its status history.
 */
class PlaceOrder
{
    public function __construct(private Cart $cart, private DeliveryPricing $pricing) {}

    /**
     * @param  array{building: string, street: string, apartment: string, floor: string, directions: string, km: float}|null  $address
     */
    public function handle(
        Customer $customer,
        OrderChannel $channel,
        PaymentMethod $payment,
        ?array $address = null,
        ?TableSession $session = null,
        ?string $carType = null,
        ?string $carColor = null,
        ?string $notes = null,
        ?UploadedFile $receipt = null,
    ): Order {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('checkout.cart_empty')]);
        }
        if (! ShopSettings::receivingOrders()) {
            throw ValidationException::withMessages(['closed' => __('orders.closed')]);
        }
        if (in_array($channel, [OrderChannel::Table, OrderChannel::Street], true) && $session?->channel() !== $channel->value) {
            throw ValidationException::withMessages(['method' => __('checkout.qr_expired')]);
        }

        $fee = 0.0;
        if ($channel === OrderChannel::Delivery) {
            $fee = $address ? $this->pricing->feeFor((float) $address['km']) : null;
            if ($fee === null) {
                throw ValidationException::withMessages(['savedAddress' => __('checkout.out_range')]);
            }
        }

        $unit = $channel === OrderChannel::Table || $channel === OrderChannel::Street ? $session->unit : null;
        $people = $channel === OrderChannel::Table ? $session->peopleCount() : 0;
        $personFee = $channel === OrderChannel::Table ? $session->personFee() : 0.0;
        $subtotal = $this->cart->subtotal();
        $receiptPath = $receipt?->store('receipts', 'local');

        $order = DB::transaction(function () use ($customer, $channel, $payment, $address, $unit, $session, $people, $personFee, $carType, $carColor, $notes, $receiptPath, $lines, $fee, $subtotal): Order {
            $order = Order::create([
                'number' => $this->nextNumber(),
                'reference' => $this->newReference(),
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'channel' => $channel,
                'delivery_method' => $channel->deliveryMethod(),
                'sales_unit_id' => $unit?->id,
                'sales_unit_name' => $unit?->name,
                // The code as it was scanned, as the platform keeps it ("TABLE 7", "table-7", …)
                'table_code' => $unit ? ($session->scannedCode ?: $unit->code) : null,
                'address' => $channel === OrderChannel::Delivery ? collect($address)->except(['km', 'origin'])->all() : null,
                'distance_km' => $channel === OrderChannel::Delivery ? $address['km'] : null,
                'car_type' => $channel === OrderChannel::Street ? $carType : null,
                'car_color' => $channel === OrderChannel::Street ? $carColor : null,
                'people' => $people,
                'subtotal' => $subtotal,
                'delivery_fee' => $fee,
                'person_fee' => $personFee,
                'discount' => 0,
                'total' => Money::round($subtotal + $fee + $personFee),
                'payment_method' => $payment,
                'payment_status' => $payment->initialPaymentStatus(),
                'receipt_path' => $receiptPath,
                'notes' => filled($notes) ? $notes : null,
                // A busy shop adds its extra wait to the time the customer is told (read again here, at the server).
                'prep_minutes' => $this->cart->prepMinutes() + ShopStatus::current()->extraMinutes,
                'status' => OrderStatus::Pending,
                'locale' => app()->getLocale(),
            ]);

            foreach ($lines as $line) {
                $order->lines()->create([
                    'product_id' => $line->product->id,
                    'name_ar' => $line->product->name_ar,
                    'name_en' => $line->product->name_en,
                    'unit_price' => $line->unitPrice(),
                    // The price before the offer, kept beside the price paid (FEATURE-REVIEW item 11)
                    'list_price' => $line->onOffer() ? $line->listUnitPrice() : null,
                    'qty' => $line->qty,
                    'options' => $line->values->map(fn ($value): array => [
                        // The value's id, so "order again" finds the same option later (FEATURE-REVIEW item 10)
                        'id' => $value->id,
                        'group_ar' => $value->group->name_ar,
                        'group_en' => $value->group->name_en,
                        'name_ar' => $value->name_ar,
                        'name_en' => $value->name_en,
                        'price' => (float) $value->price,
                    ])->all(),
                    'note' => $line->note !== '' ? $line->note : null,
                    'total' => $line->total(),
                ]);
            }

            $order->statusChanges()->create(['from_status' => null, 'to_status' => OrderStatus::Pending->value]);

            return $order;
        });

        $this->cart->clear();
        StaffPush::newOrder($order);

        return $order;
    }

    /**
     * Order numbers follow on from config('shop.orders.first_number'); the row lock keeps two orders from sharing one.
     */
    private function nextNumber(): int
    {
        $last = Order::lockForUpdate()->max('number');

        return $last ? $last + 1 : (int) config('shop.orders.first_number');
    }

    /**
     * The tracking link's key: random, so nobody can guess another customer's order.
     */
    private function newReference(): string
    {
        do {
            $reference = Str::lower(Str::random(10));
        } while (Order::where('reference', $reference)->exists());

        return $reference;
    }
}
