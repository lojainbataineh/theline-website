<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LoyaltyEntryType;
use App\Filament\Pages\Settings\LoyaltySettings;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\LoyaltyReward;
use App\Models\LoyaltySettingChange;
use App\Models\Product;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\RewardRules;
use App\Shop\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Loyalty points for the dashboard app (FEATURE-REVIEW item 13), with the web admin's rules:
 * the rule and on / off (LoyaltySettings), the rewards (RewardRules, LoyaltyRewardPolicy), a customer's balance and
 * history, and manual changes with a reason. Every endpoint here except the customer's balance needs an owner with
 * the "manage loyalty" permission (route middleware "loyalty"); the balance is for owners, like the customer page.
 */
class LoyaltyController extends Controller
{
    public function settings(): JsonResponse
    {
        return $this->currentSettings();
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'loyalty.enabled' => ['required', 'boolean'],
            'loyalty.earn.amount' => ['required', 'numeric', 'min:0.1', 'max:1000', 'decimal:0,2'],
            'loyalty.earn.points' => ['required', 'integer', 'min:1', 'max:1000'],
            'loyalty.include_delivery' => ['required', 'boolean'],
            // «تبديل النقاط» and the rewards switch: optional, so older app builds (earning rule only) keep working
            'loyalty.rewards_enabled' => ['sometimes', 'boolean'],
            'loyalty.redeem' => ['sometimes', 'array'],
            'loyalty.redeem.enabled' => ['sometimes', 'boolean'],
            'loyalty.redeem.mode' => ['sometimes', 'in:value,steps'],
            'loyalty.redeem.value.points' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'loyalty.redeem.value.jod' => ['sometimes', 'numeric', 'min:0.001', 'max:100', 'decimal:0,3'],
            'loyalty.redeem.steps' => ['sometimes', 'array', 'max:20'],
            'loyalty.redeem.steps.*.points' => ['required', 'integer', 'min:1', 'max:100000'],
            'loyalty.redeem.steps.*.kind' => ['required', 'in:amount,percent'],
            'loyalty.redeem.steps.*.amount' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'loyalty.redeem.steps.*.percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'loyalty.redeem.steps.*.max' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'loyalty.redeem.min_points' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000'],
            'loyalty.redeem.max_share' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // Keys an older build does not send keep their saved values
        $values = LoyaltySettings::prepareValues(collect(LoyaltySettings::keys())
            ->filter(fn (string $key): bool => in_array($key, LoyaltySettings::EARN_KEYS, true) || $request->has($key))
            ->mapWithKeys(fn (string $key): array => [$key => $request->input($key)])->all());

        if ($errors = LoyaltySettings::checkValues($values)) {
            throw ValidationException::withMessages(collect($errors)->mapWithKeys(fn (string $message, string $field): array => [Str::after($field, 'data.') => $message])->all());
        }

        $before = Arr::only(ShopSettings::current(), LoyaltySettings::keys());
        ShopSettings::setMany($values);
        LoyaltySettingChange::record($request->user(), 'app', $before, $values);

        return $this->currentSettings();
    }

    /** The live example, as the web page shows it, for any amount and points the app is typing. */
    public function example(Request $request): JsonResponse
    {
        return response()->json(['data' => ['text' => LoyaltySettings::example($request->query('amount'), $request->query('points'))]]);
    }

    /**
     * «تبديل النقاط»: the value way's example and what it costs, for the values the app is typing (not saved).
     */
    public function redeemPreview(Request $request): JsonResponse
    {
        $current = ShopSettings::current();
        $values = [
            'loyalty.earn.amount' => $request->input('earn_amount', $current['loyalty.earn.amount']),
            'loyalty.earn.points' => $request->input('earn_points', $current['loyalty.earn.points']),
            'loyalty.redeem.mode' => $request->input('mode', $current['loyalty.redeem.mode']),
            'loyalty.redeem.value.points' => $request->input('value_points', $current['loyalty.redeem.value.points']),
            'loyalty.redeem.value.jod' => $request->input('value_jod', $current['loyalty.redeem.value.jod']),
            'loyalty.redeem.steps' => (array) $request->input('steps', $current['loyalty.redeem.steps']),
        ];
        $costs = LoyaltySettings::costs($values);

        return response()->json(['data' => [
            'example' => LoyaltySettings::valueExample($values['loyalty.redeem.value.points'], $values['loyalty.redeem.value.jod']),
            'costs' => $costs,
            'warn' => collect($costs)->contains('warn', true) ? __('loyalty.admin.cost_warn') : null,
        ]]);
    }

    public function rewards(): JsonResponse
    {
        $rewards = LoyaltyReward::query()->with('product')->withCount('orders')->orderBy('sort')->orderBy('id')->get();

        return response()->json([
            'data' => $rewards->map(fn (LoyaltyReward $reward): array => $this->reward($reward))->values(),
            'types' => collect(RewardRules::types())->map(fn (string $type): array => ['value' => $type, 'label' => __('loyalty.type.'.$type)])->values(),
        ]);
    }

    /** Items a free-item reward may give: available and listed on the menu. */
    public function products(): JsonResponse
    {
        return response()->json([
            'data' => RewardRules::products()->get()->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => app()->getLocale() === 'en' ? ($product->name_en ?: $product->name_ar) : $product->name_ar,
                'price' => (float) $product->unitPrice(),
            ])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = RewardRules::tidy($request->validate(RewardRules::api(true)));
        $data['sort'] = (int) LoyaltyReward::max('sort') + 1;

        return response()->json(['data' => $this->reward(LoyaltyReward::create($data)->load('product')->loadCount('orders'))], 201);
    }

    public function update(Request $request, LoyaltyReward $reward): JsonResponse
    {
        $data = RewardRules::tidy($request->validate(RewardRules::api(false, $reward)), $reward);
        $reward->update($data);

        return response()->json(['data' => $this->reward($reward->fresh('product')->loadCount('orders'))]);
    }

    /** The quick switch on the list row: stop or restart a reward. */
    public function active(Request $request, LoyaltyReward $reward): JsonResponse
    {
        $reward->update($request->validate(['active' => ['required', 'boolean']]));

        return response()->json(['data' => $this->reward($reward->load('product')->loadCount('orders'))]);
    }

    /** The order customers see: the ids in their new order. */
    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer', 'distinct', 'exists:loyalty_rewards,id']])['ids'];

        DB::transaction(function () use ($ids): void {
            foreach (array_values($ids) as $position => $id) {
                LoyaltyReward::whereKey($id)->update(['sort' => $position + 1]);
            }
        });

        return $this->rewards();
    }

    public function image(Request $request, LoyaltyReward $reward): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'max:4096']]);
        $reward->update(['image' => Storage::disk('site_images')->putFile('images/uploads/rewards', $request->file('image'))]);

        return response()->json(['data' => $this->reward($reward->load('product')->loadCount('orders'))]);
    }

    /** Only a reward never used on an order; a used one is stopped instead (409). */
    public function destroy(Request $request, LoyaltyReward $reward): JsonResponse
    {
        abort_unless($request->user()->can('delete', $reward), 409, __('loyalty.api.used'));
        $reward->delete();

        return response()->json(null, 204);
    }

    /** A customer's balance, pending points and history (newest first). Owners, like the customer page. */
    public function customer(Request $request, Customer $customer): JsonResponse
    {
        $entries = $customer->loyaltyEntries()->with(['order:id,number', 'user:id,name'])->latest('id')->limit(100)->get();

        return response()->json(['data' => [
            'balance' => Points::balance($customer),
            'pending' => Points::pending($customer),
            'can_adjust' => $request->user()->canManageLoyalty(),
            'history' => $entries->map(fn (LoyaltyEntry $entry): array => [
                'id' => $entry->id,
                'type' => $entry->type->value,
                'type_label' => $entry->type->label(),
                'points' => $entry->points,
                'order_number' => $entry->order?->number,
                'reason' => $entry->reason,
                'by' => $entry->user?->name,
                'at' => $entry->created_at->toIso8601String(),
            ])->values(),
        ]]);
    }

    /**
     * «سجل التعديلات»: every manual change of points, newest first: the customer, the points, the reason, who made it
     * and when.
     */
    public function adjustments(): JsonResponse
    {
        $entries = LoyaltyEntry::query()
            ->where('type', LoyaltyEntryType::Adjust->value)
            ->with(['customer:id,name,phone', 'user:id,name'])
            ->latest('id')
            ->paginate(30);

        return response()->json([
            'data' => $entries->getCollection()->map(fn (LoyaltyEntry $entry): array => [
                'id' => $entry->id,
                'points' => $entry->points,
                'reason' => $entry->reason,
                'by' => $entry->user?->name,
                'at' => $entry->created_at->toIso8601String(),
                'customer' => $entry->customer ? ['id' => $entry->customer->id, 'name' => $entry->customer->name, 'phone' => $entry->customer->phone] : null,
            ])->values(),
            'meta' => ['current_page' => $entries->currentPage(), 'last_page' => $entries->lastPage(), 'total' => $entries->total()],
            // Changes of the loyalty settings (new key; older builds read `data` only)
            'setting_changes' => $entries->currentPage() === 1 ? LoyaltySettingChange::with('user:id,name')->latest('id')->limit(30)->get()
                ->map(fn (LoyaltySettingChange $change): array => [
                    'id' => $change->id,
                    'by' => $change->user?->name,
                    'source' => $change->source,
                    'at' => $change->created_at->toIso8601String(),
                    'changes' => $change->changes,
                ])->values() : [],
        ]);
    }

    /**
     * «نقاط ولاء العملاء»: every customer with a points record and their balance (the sum of the record), highest
     * first; a name or phone search narrows it. Each opens the customer's balance and record.
     */
    public function balances(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:60']]);
        $q = trim((string) $request->query('q'));

        $customers = Customer::query()
            ->select('customers.id', 'customers.name', 'customers.phone')
            ->join('loyalty_entries', 'loyalty_entries.customer_id', '=', 'customers.id')
            ->selectRaw('SUM(loyalty_entries.points) as balance, MAX(loyalty_entries.created_at) as last_at')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('customers.name', 'like', "%{$q}%")->orWhere('customers.phone', 'like', "%{$q}%")))
            ->groupBy('customers.id', 'customers.name', 'customers.phone')
            ->orderByDesc('balance')
            ->orderByDesc('last_at')
            ->paginate(30)
            ->withQueryString();

        return response()->json([
            'data' => $customers->getCollection()->map(fn (Customer $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'balance' => (int) $c->balance,
                'last_at' => $c->last_at ? Carbon::parse($c->last_at)->toIso8601String() : null,
            ])->values(),
            'meta' => ['current_page' => $customers->currentPage(), 'last_page' => $customers->lastPage(), 'total' => $customers->total()],
        ]);
    }

    /**
     * A manual change: points (+ or −, not 0), a required reason, and a key the app makes once per form (a UUID), so a
     * retry or a double tap counts once.
     */
    public function adjust(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'points' => ['required', 'integer', 'not_in:0', 'min:-100000', 'max:100000'],
            'reason' => ['required', 'string', 'max:300'],
            'key' => ['required', 'string', 'uuid'],
        ]);

        Points::adjust($customer, (int) $data['points'], $data['reason'], $request->user(), $data['key']);

        return $this->customer($request, $customer);
    }

    private function currentSettings(): JsonResponse
    {
        $data = Arr::undot(Arr::only(ShopSettings::current(), LoyaltySettings::keys()));

        $flat = Arr::only(ShopSettings::current(), LoyaltySettings::keys());
        $costs = LoyaltySettings::costs($flat);

        return response()->json([
            'data' => $data,
            'example' => LoyaltySettings::example(Arr::get($data, 'loyalty.earn.amount'), Arr::get($data, 'loyalty.earn.points')),
            'redeem_example' => LoyaltySettings::valueExample($flat['loyalty.redeem.value.points'], $flat['loyalty.redeem.value.jod']),
            'redeem_costs' => $costs,
            'redeem_warn' => collect($costs)->contains('warn', true) ? __('loyalty.admin.cost_warn') : null,
            'delivery_enabled' => (bool) config('shop.delivery.enabled'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function reward(LoyaltyReward $reward): array
    {
        return [
            'id' => $reward->id,
            'type' => $reward->type->value,
            'type_label' => $reward->type->label(),
            'points' => $reward->points,
            'name_ar' => $reward->name_ar,
            'name_en' => $reward->name_en,
            'text_ar' => $reward->text_ar,
            'text_en' => $reward->text_en,
            'discount_jod' => $reward->discount_fils !== null ? $reward->discountJod() : null,
            'product_id' => $reward->product_id,
            'product_name' => $reward->product?->name_ar,
            'ends_on' => $reward->ends_on?->toDateString(),
            'per_customer_limit' => $reward->per_customer_limit,
            'active' => $reward->active,
            'ended' => $reward->ended(),
            'sort' => $reward->sort,
            'image_url' => $reward->imageUrl() ? url($reward->imageUrl()) : null,
            'times_used' => (int) ($reward->orders_count ?? 0),
            'can_delete' => (int) ($reward->orders_count ?? 0) === 0,
        ];
    }
}
