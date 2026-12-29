<?php

namespace App\Shop;

use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The guest's cart, kept in the session. Behaves like Baianati Platform's cart:
 * the same item with the same options and note is one line; "−" on a menu card lowers the item's plain line
 * (no options, no note); "+" stops at the item's stock counter. Prices always come from the catalogue.
 */
class Cart
{
    private const SESSION_KEY = 'cart.lines';

    public const MAX_QTY = 99;

    /** @var Collection<int, CartLine>|null */
    private ?Collection $resolved = null;

    /**
     * Adds an item. Throws a ValidationException (as the platform's messages) when the item cannot be added.
     *
     * @param  list<int>  $valueIds
     */
    public function add(int $productId, int $qty = 1, array $valueIds = [], string $note = ''): CartLine
    {
        $product = Product::with('optionGroups.values')->find($productId);
        $note = trim($note);

        if (! $product || ! $product->isOrderable()) {
            throw ValidationException::withMessages(['product_id' => __('shop.unavailable_item')]);
        }
        if ($qty < 1 || $qty > self::MAX_QTY) {
            throw ValidationException::withMessages(['qty' => __('shop.bad_qty')]);
        }
        if (mb_strlen($note) > (int) config('shop.note_max_length')) {
            throw ValidationException::withMessages(['note' => __('shop.note_long')]);
        }

        $values = $this->validatedValues($product, $valueIds);
        $this->ensureStock($product, $this->qtyByProduct()[$product->id] ?? 0, $qty);
        $key = $this->lineKey($product->id, $values->pluck('id')->all(), $note);
        $lines = $this->storedLines();

        if (isset($lines[$key])) {
            $lines[$key]['qty'] = min(self::MAX_QTY, $lines[$key]['qty'] + $qty);
        } else {
            $lines[$key] = ['product_id' => $product->id, 'qty' => $qty, 'values' => $values->pluck('id')->all(), 'note' => $note];
        }

        $this->store($lines);

        return $this->lines()->firstWhere('key', $key);
    }

    /**
     * Sets a line's quantity; 0 or less removes it.
     */
    public function setQty(string $key, int $qty): void
    {
        $lines = $this->storedLines();

        if (! isset($lines[$key])) {
            return;
        }

        if ($qty <= 0) {
            unset($lines[$key]);
        } else {
            $qty = min(self::MAX_QTY, $qty);
            $line = $this->lines()->firstWhere('key', $key);
            if ($line && $qty > $line->qty) {
                $this->ensureStock($line->product, $this->qtyByProduct()[$line->product->id] ?? 0, $qty - $line->qty);
            }
            $lines[$key]['qty'] = $qty;
        }

        $this->store($lines);
    }

    public function remove(string $key): void
    {
        $this->setQty($key, 0);
    }

    /**
     * The menu card's "−" (platform changeMenuSimpleProductQty): lowers the item's plain line by one. Items with
     * options have no stepper on the card, so nothing happens for them.
     */
    public function decrementProduct(int $productId): void
    {
        $line = $this->lines()->firstWhere('key', $this->lineKey($productId, [], ''));

        if ($line) {
            $this->setQty($line->key, $line->qty - 1);
        }
    }

    /**
     * Quantity of the item's plain line (no options, no note): what the menu card's stepper shows.
     *
     * @return array<int, int>
     */
    public function plainQtyByProduct(): array
    {
        return $this->lines()
            ->filter(fn (CartLine $line): bool => $line->key === $this->lineKey($line->product->id, [], ''))
            ->mapWithKeys(fn (CartLine $line): array => [$line->product->id => $line->qty])
            ->all();
    }

    public function clear(): void
    {
        $this->store([]);
    }

    /**
     * Lines with current catalogue prices. Lines whose item is no longer orderable, or whose options changed, are dropped.
     *
     * @return Collection<int, CartLine>
     */
    public function lines(): Collection
    {
        if ($this->resolved) {
            return $this->resolved;
        }

        $stored = $this->storedLines();
        $products = Product::with('optionGroups.values')->findMany(array_column($stored, 'product_id'))->keyBy('id');
        $lines = collect();
        $dirty = false;

        foreach ($stored as $key => $line) {
            $product = $products->get($line['product_id']);
            $values = $product?->optionGroups->flatMap->values->whereIn('id', $line['values'])->values();

            if (! $product || ! $product->isOrderable() || $values->count() !== count($line['values'])) {
                $dirty = true;

                continue;
            }

            $lines->push(new CartLine((string) $key, $product, (int) $line['qty'], $values, (string) $line['note']));
        }

        if ($dirty) {
            $this->store($lines->mapWithKeys(fn (CartLine $line): array => [$line->key => $stored[$line->key]])->all());
        }

        return $this->resolved = $lines;
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    public function count(): int
    {
        return (int) $this->lines()->sum('qty');
    }

    public function subtotal(): float
    {
        return Money::round($this->lines()->sum(fn (CartLine $line): float => $line->total()));
    }

    /**
     * Quantity in the cart per product id (the menu cards show it on their stepper).
     *
     * @return array<int, int>
     */
    public function qtyByProduct(): array
    {
        return $this->lines()->groupBy(fn (CartLine $line): int => $line->product->id)
            ->map(fn (Collection $lines): int => (int) $lines->sum('qty'))
            ->all();
    }

    /**
     * The longest preparation time of the items in the cart, in minutes (an item without a time takes the default).
     */
    public function prepMinutes(): int
    {
        return OrderTimes::slowest($this->lines()->map(fn (CartLine $line) => $line->product));
    }

    /**
     * What the storefront scripts need after every change.
     *
     * @return array{count: int, subtotal: float, subtotal_label: string, qty: object, plain: object}
     */
    public function state(): array
    {
        return [
            'count' => $this->count(),
            'subtotal' => $this->subtotal(),
            'subtotal_label' => Money::format($this->subtotal()),
            'qty' => (object) $this->qtyByProduct(),
            'plain' => (object) $this->plainQtyByProduct(),
        ];
    }

    /**
     * Platform menuRemainingQty: the stock counter minus everything of this item already in the cart.
     */
    private function ensureStock(Product $product, int $inCart, int $adding): void
    {
        $limit = $product->stockLimit();

        if ($limit !== null && $inCart + $adding > $limit) {
            throw ValidationException::withMessages(['qty' => __('shop.max_reached')]);
        }
    }

    /**
     * @param  list<int>  $valueIds
     * @return Collection<int, OptionValue>
     */
    private function validatedValues(Product $product, array $valueIds): Collection
    {
        $valueIds = array_values(array_unique(array_map('intval', $valueIds)));
        $errors = [];
        $chosen = collect();

        foreach ($product->optionGroups as $group) {
            $picked = $group->values->whereIn('id', $valueIds);

            if ($group->required && $picked->isEmpty()) {
                $errors["options.{$group->id}"] = __('shop.required_err');
            }
            if ($group->isSingleChoice() && $picked->count() > 1) {
                $errors["options.{$group->id}"] = __('shop.one_choice');
            }

            $chosen = $chosen->merge($picked);
        }

        if ($chosen->count() !== count($valueIds)) {
            $errors['options'] = __('shop.bad_option');
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $chosen->values();
    }

    /**
     * @param  list<int>  $valueIds
     */
    private function lineKey(int $productId, array $valueIds, string $note): string
    {
        sort($valueIds);

        return substr(sha1($productId.'|'.implode(',', $valueIds).'|'.$note), 0, 16);
    }

    /**
     * @return array<string, array{product_id: int, qty: int, values: list<int>, note: string}>
     */
    private function storedLines(): array
    {
        $lines = session(self::SESSION_KEY, []);

        return is_array($lines) ? $lines : [];
    }

    /**
     * @param  array<string, array{product_id: int, qty: int, values: list<int>, note: string}>  $lines
     */
    private function store(array $lines): void
    {
        session([self::SESSION_KEY => $lines]);
        $this->resolved = null;
    }
}
