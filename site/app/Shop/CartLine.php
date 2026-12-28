<?php

namespace App\Shop;

use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * One cart line with prices worked out from the catalogue (never from what the browser sends).
 */
final class CartLine
{
    /**
     * @param  Collection<int, OptionValue>  $values
     */
    public function __construct(
        public readonly string $key,
        public readonly Product $product,
        public readonly int $qty,
        public readonly Collection $values,
        public readonly string $note,
    ) {}

    public function unitPrice(): float
    {
        return Money::round($this->product->unitPrice() + (float) $this->values->sum('price'));
    }

    /** One unit without the offer, options included: struck through in the cart, kept on the order line. */
    public function listUnitPrice(): float
    {
        return Money::round($this->product->listPrice() + (float) $this->values->sum('price'));
    }

    public function onOffer(): bool
    {
        return $this->product->onOffer();
    }

    public function total(): float
    {
        return Money::round($this->unitPrice() * $this->qty);
    }

    /**
     * The chosen options, for example "صوص بافلو · بطاطا + مشروب غازي".
     */
    public function optionsText(): string
    {
        return $this->values->map(fn (OptionValue $value): string => $value->tr('name'))->implode(' · ');
    }

    /**
     * @return array{key: string, product_id: int, name: string, image: string, qty: int, options: string, note: string, unit: float, total: float, total_label: string}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'product_id' => $this->product->id,
            'name' => $this->product->tr('name'),
            'image' => $this->product->imageUrl(),
            'qty' => $this->qty,
            'options' => $this->optionsText(),
            'note' => $this->note,
            'unit' => $this->unitPrice(),
            'total' => $this->total(),
            'total_label' => Money::format($this->total()),
        ];
    }
}
