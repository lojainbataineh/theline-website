<?php

namespace App\Shop\Loyalty;

use App\Enums\RewardType;
use App\Models\LoyaltyReward;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule as ValidationRule;

/**
 * The reward form's rules, the same in the web admin and the API: points needed, names and texts in both languages,
 * type, the discount in JOD (two decimals) or the free menu item, an optional end date and limit per customer.
 * Free delivery can be picked only while home delivery is switched on (it is OFF at launch, BRIEF 8.2).
 */
final class RewardRules
{
    /** @return list<string> */
    public static function types(?LoyaltyReward $editing = null): array
    {
        return collect(RewardType::cases())
            ->filter(fn (RewardType $type): bool => $type !== RewardType::FreeDelivery || config('shop.delivery.enabled') || $editing?->type === RewardType::FreeDelivery)
            ->map(fn (RewardType $type): string => $type->value)
            ->values()
            ->all();
    }

    /** Items a free-item reward may give: available and listed on the menu. */
    public static function products(): Builder
    {
        return Product::query()->where('available', true)->where('listed_on_menu', true)->orderBy('name_ar');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function api(bool $creating, ?LoyaltyReward $editing = null): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return [
            'type' => [$required, ValidationRule::in(self::types($editing))],
            'points' => [$required, 'integer', 'min:1', 'max:100000'],
            'name_ar' => [$required, 'string', 'max:80'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:80'],
            'text_ar' => ['sometimes', 'nullable', 'string', 'max:300'],
            'text_en' => ['sometimes', 'nullable', 'string', 'max:300'],
            'discount_jod' => ['nullable', 'required_if:type,discount', 'numeric', 'min:0.05', 'max:1000', 'decimal:0,2'],
            'product_id' => ['nullable', 'required_if:type,free_item', 'integer', ValidationRule::exists('products', 'id')->where('available', true)->where('listed_on_menu', true)],
            'ends_on' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
            'per_customer_limit' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Keeps only the fields of the chosen type: a discount has no item, a free item has no discount.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function tidy(array $data, ?LoyaltyReward $editing = null): array
    {
        $type = RewardType::from($data['type'] ?? $editing?->type->value);

        if (array_key_exists('discount_jod', $data)) {
            $data['discount_fils'] = $data['discount_jod'] === null ? null : Fils::of(round((float) $data['discount_jod'], 2));
            unset($data['discount_jod']);
        }
        if ($type !== RewardType::Discount) {
            $data['discount_fils'] = null;
        }
        if ($type !== RewardType::FreeItem) {
            $data['product_id'] = null;
        }

        return $data;
    }
}
