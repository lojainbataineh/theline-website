<?php

namespace App\Filament\Pages\Settings;

use App\Models\LoyaltySettingChange;
use App\Shop\Loyalty\Fils;
use App\Shop\Loyalty\Redeem;
use App\Shop\Loyalty\Rule;
use App\Shop\Money;
use App\Shop\ShopSettings;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * Loyalty points (FEATURE-REVIEW item 13): on or off (off at launch), the rule "every [amount] JOD = [points] points"
 * with a live example, and whether the delivery fee counts; «تبديل النقاط» (points to a discount on the items, never
 * cash) with its two ways, limits and what it costs; the rewards switch; the log of settings changes. Only an owner with the "manage loyalty" permission.
 */
class LoyaltySettings extends SettingsPage
{
    /** Order amounts the live example shows; 9.60 JOD is the shop's average order. */
    public const EXAMPLES = [5.0, 9.6, 12.5, 30.0];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'loyalty/settings';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canManageLoyalty();
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.loyalty');
    }

    public static function getNavigationLabel(): string
    {
        return __('loyalty.admin.settings');
    }

    public function getTitle(): string
    {
        return __('loyalty.admin.settings');
    }

    /** The earning rule's keys: what older app builds send. */
    public const EARN_KEYS = ['loyalty.enabled', 'loyalty.earn.amount', 'loyalty.earn.points', 'loyalty.include_delivery'];

    /** «تبديل النقاط» and the rewards switch: optional in an API save, so older app builds keep working. */
    public const REDEEM_KEYS = [
        'loyalty.rewards_enabled', 'loyalty.redeem.enabled', 'loyalty.redeem.mode', 'loyalty.redeem.value.points',
        'loyalty.redeem.value.jod', 'loyalty.redeem.steps', 'loyalty.redeem.min_points', 'loyalty.redeem.max_share',
    ];

    public static function keys(): array
    {
        return [...self::EARN_KEYS, ...self::REDEEM_KEYS];
    }

    public static function prepareValues(array $values): array
    {
        $current = ShopSettings::current();
        // A way that is not shown keeps its saved settings (its hidden fields send nothing)
        foreach (['loyalty.redeem.value.points', 'loyalty.redeem.value.jod', 'loyalty.redeem.steps', 'loyalty.redeem.mode', 'loyalty.rewards_enabled', 'loyalty.redeem.enabled'] as $key) {
            if (! array_key_exists($key, $values) || $values[$key] === null) {
                $values[$key] = $current[$key] ?? config('shop.'.$key);
            }
        }
        foreach (['loyalty.redeem.min_points', 'loyalty.redeem.max_share'] as $key) {
            if (! array_key_exists($key, $values)) {
                $values[$key] = $current[$key] ?? null;
            }
        }

        $values['loyalty.enabled'] = (bool) $values['loyalty.enabled'];
        $values['loyalty.include_delivery'] = (bool) $values['loyalty.include_delivery'];
        $values['loyalty.earn.amount'] = round((float) $values['loyalty.earn.amount'], 2);
        $values['loyalty.earn.points'] = (int) $values['loyalty.earn.points'];
        $values['loyalty.rewards_enabled'] = (bool) $values['loyalty.rewards_enabled'];
        $values['loyalty.redeem.enabled'] = (bool) $values['loyalty.redeem.enabled'];
        $values['loyalty.redeem.mode'] = $values['loyalty.redeem.mode'] === 'steps' ? 'steps' : 'value';
        $values['loyalty.redeem.value.points'] = (int) $values['loyalty.redeem.value.points'];
        $values['loyalty.redeem.value.jod'] = round((float) $values['loyalty.redeem.value.jod'], 3);
        $values['loyalty.redeem.steps'] = collect($values['loyalty.redeem.steps'] ?? [])->values()->map(function ($step): array {
            $percent = data_get($step, 'kind') === 'percent';

            return [
                'points' => (int) data_get($step, 'points'),
                'kind' => $percent ? 'percent' : 'amount',
                'amount' => $percent ? null : round((float) data_get($step, 'amount'), 3),
                'percent' => $percent ? (int) data_get($step, 'percent') : null,
                'max' => $percent && filled(data_get($step, 'max')) ? round((float) data_get($step, 'max'), 3) : null,
            ];
        })->sortBy('points')->values()->all();
        foreach (['loyalty.redeem.min_points', 'loyalty.redeem.max_share'] as $key) {
            $values[$key] = filled($values[$key]) ? (int) $values[$key] : null;
        }

        return $values;
    }

    public static function checkValues(array $values): array
    {
        $errors = [];
        $error = fn (string $key): string => __('loyalty.admin.redeem_errors.'.$key);
        if ($values['loyalty.earn.amount'] < 0.1 || $values['loyalty.earn.amount'] > 1000) {
            $errors['data.loyalty.earn.amount'] = __('loyalty.admin.amount_range');
        }
        if ($values['loyalty.earn.points'] < 1 || $values['loyalty.earn.points'] > 1000) {
            $errors['data.loyalty.earn.points'] = __('loyalty.admin.points_range');
        }
        if ($values['loyalty.redeem.value.points'] < 1 || $values['loyalty.redeem.value.points'] > 1000) {
            $errors['data.loyalty.redeem.value.points'] = $error('value_points');
        }
        if ($values['loyalty.redeem.value.jod'] < 0.001 || $values['loyalty.redeem.value.jod'] > 100) {
            $errors['data.loyalty.redeem.value.jod'] = $error('value_jod');
        }
        $steps = $values['loyalty.redeem.steps'];
        if ($values['loyalty.redeem.enabled'] && $values['loyalty.redeem.mode'] === 'steps' && $steps === []) {
            $errors['data.loyalty.redeem.steps'] = $error('steps_needed');
        }
        $points = array_column($steps, 'points');
        foreach ($steps as $i => $step) {
            if ($step['points'] < 1 || $step['points'] > 100000 || count(array_keys($points, $step['points'])) > 1) {
                $errors["data.loyalty.redeem.steps.{$i}.points"] = $error('step_points');
            }
            if ($step['kind'] === 'amount' && ($step['amount'] < 0.05 || $step['amount'] > 1000)) {
                $errors["data.loyalty.redeem.steps.{$i}.amount"] = $error('step_amount');
            }
            if ($step['kind'] === 'percent' && ($step['percent'] < 1 || $step['percent'] > 100)) {
                $errors["data.loyalty.redeem.steps.{$i}.percent"] = $error('step_percent');
            }
            if ($step['kind'] === 'percent' && ($step['max'] === null || $step['max'] < 0.05 || $step['max'] > 1000)) {
                $errors["data.loyalty.redeem.steps.{$i}.max"] = $error('step_max');
            }
        }
        $min = $values['loyalty.redeem.min_points'];
        if ($min !== null && ($min < 1 || $min > 100000)) {
            $errors['data.loyalty.redeem.min_points'] = $error('min_points');
        }
        $share = $values['loyalty.redeem.max_share'];
        if ($share !== null && ($share < 1 || $share > 100)) {
            $errors['data.loyalty.redeem.max_share'] = $error('max_share');
        }

        return $errors;
    }

    public static function saved(array $before, array $after, string $source): void
    {
        LoyaltySettingChange::record(auth()->user(), $source, $before, $after);
    }

    /** "20 نقطة = خصم 5.00 د.أ" under the value way, from the values being typed. */
    public static function valueExample(mixed $points, mixed $jod, ?string $locale = null): string
    {
        if (! is_numeric($points) || (int) $points < 1 || ! is_numeric($jod) || (float) $jod <= 0) {
            return __('loyalty.admin.example_wait', [], $locale);
        }

        return collect([20, 50, 100])
            ->map(fn (int $n): string => __('loyalty.admin.value_example', ['n' => $n, 'v' => Money::format(Fils::toJod(intdiv($n, (int) $points) * Fils::of($jod)), $locale)], $locale))
            ->implode(' · ');
    }

    /**
     * What points give back per 100 JOD of purchases under the present earning rule: one line for the value way, one
     * per step; a warning above 10 %.
     *
     * @param  array<string, mixed>  $values  dotted keys
     * @return list<array{label: string, text: string, warn: bool}>
     */
    public static function costs(array $values, ?string $locale = null): array
    {
        $amount = (float) ($values['loyalty.earn.amount'] ?? 0);
        $earnPoints = (int) ($values['loyalty.earn.points'] ?? 0);
        if ($amount < 0.1 || $earnPoints < 1) {
            return [];
        }
        $earn = new Rule(Fils::of($amount), $earnPoints, false);
        $line = function (string $label, ?float $back, bool $upTo) use ($locale): array {
            if ($back === null) {
                return ['label' => $label, 'text' => __('loyalty.admin.cost_unknown', [], $locale), 'warn' => false];
            }
            $percent = round($back, 2);

            return [
                'label' => $label,
                'text' => __($upTo ? 'loyalty.admin.cost_up_to' : 'loyalty.admin.cost_line', ['v' => number_format($back, 2, '.', ''), 'p' => rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.')], $locale),
                'warn' => $back > 10,
            ];
        };

        if (($values['loyalty.redeem.mode'] ?? 'value') === 'steps') {
            return collect(Redeem::cleanSteps($values['loyalty.redeem.steps'] ?? []))
                ->map(fn (array $step): array => $line(
                    Redeem::stepLabel($step, $locale),
                    Redeem::returnPer100($earn, $step['points'], $step['kind'] === 'amount' ? $step['amount_fils'] : $step['max_fils']),
                    $step['kind'] === 'percent',
                ))->all();
        }

        $points = (int) ($values['loyalty.redeem.value.points'] ?? 0);
        $fils = Fils::of($values['loyalty.redeem.value.jod'] ?? 0);

        return $points > 0 && $fils > 0 ? [$line(__('loyalty.admin.mode_value', [], $locale), Redeem::returnPer100($earn, $points, $fils), false)] : [];
    }

    /** The cost lines as HTML for the admin page (escaped text, a warning in red). */
    public static function costsHtml(array $values): HtmlString
    {
        $lines = self::costs($values);
        if ($lines === []) {
            return new HtmlString('—');
        }
        $warn = collect($lines)->contains('warn', true);

        return new HtmlString(
            ($warn ? '<p style="color:#dc2626;font-weight:700;margin:0 0 6px">⚠️ '.e(__('loyalty.admin.cost_warn')).'</p>' : '')
            .collect($lines)->map(fn (array $line): string => '<p style="margin:2px 0'.($line['warn'] ? ';color:#dc2626' : '').'">'.(count($lines) > 1 ? '<b>'.e($line['label']).':</b> ' : '').e($line['text']).'</p>')->implode('')
        );
    }

    /** The latest settings changes for the log under the form. */
    public static function logHtml(): HtmlString
    {
        $changes = LoyaltySettingChange::with('user')->latest('id')->limit(15)->get();
        if ($changes->isEmpty()) {
            return new HtmlString(e(__('loyalty.admin.log_none')));
        }

        return new HtmlString($changes->map(fn (LoyaltySettingChange $change): string => '<p style="margin:4px 0"><b>'.e($change->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i')).'</b> · '.e($change->user?->name ?? '—').' · '.e($change->source).'<br><small>'
            .e(collect($change->changes)->map(fn (array $c): string => $c['key'].': '.json_encode($c['from'], JSON_UNESCAPED_UNICODE).' → '.json_encode($c['to'], JSON_UNESCAPED_UNICODE))->implode(' · ')).'</small></p>')->implode(''));
    }

    /**
     * "5.00 JOD → 1 point" lines for the live example, from the values being typed.
     */
    public static function example(mixed $amount, mixed $points): string
    {
        if (! is_numeric($amount) || (float) $amount < 0.1 || ! is_numeric($points) || (int) $points < 1) {
            return __('loyalty.admin.example_wait');
        }

        $rule = new Rule(Fils::of(round((float) $amount, 2)), (int) $points, false);

        return collect(self::EXAMPLES)
            ->map(fn (float $total): string => __('loyalty.admin.example_line', ['total' => Money::format($total), 'n' => $rule->pointsFor(Fils::of($total))]))
            ->implode(' · ');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('loyalty.admin.settings'))->description(__('loyalty.admin.settings_intro'))->columns(2)->schema([
                Toggle::make('loyalty.enabled')->label(__('loyalty.admin.enabled'))->helperText(__('loyalty.admin.enabled_help'))->columnSpanFull(),
                TextInput::make('loyalty.earn.amount')->label(__('loyalty.admin.amount'))->helperText(__('loyalty.admin.amount_help'))
                    ->numeric()->minValue(0.1)->maxValue(1000)->step(0.05)->suffix('JOD')->required()->live(debounce: 400),
                TextInput::make('loyalty.earn.points')->label(__('loyalty.admin.points'))->helperText(__('loyalty.admin.points_help'))
                    ->integer()->minValue(1)->maxValue(1000)->required()->live(debounce: 400),
                TextEntry::make('example')->label(__('loyalty.admin.example'))->columnSpanFull()
                    ->state(fn (Get $get): string => self::example($get('loyalty.earn.amount'), $get('loyalty.earn.points'))),
                Toggle::make('loyalty.include_delivery')->label(__('loyalty.admin.include_delivery'))
                    ->helperText(__('loyalty.admin.include_delivery_help'))->columnSpanFull(),
            ]),

            // «تبديل النقاط», under the earning rule; points are never exchanged for cash
            Section::make(__('loyalty.admin.redeem_section'))->description(__('loyalty.admin.redeem_intro'))->columns(2)->schema([
                Toggle::make('loyalty.redeem.enabled')->label(__('loyalty.admin.redeem_enabled'))->helperText(__('loyalty.admin.redeem_enabled_help'))->columnSpanFull(),
                ToggleButtons::make('loyalty.redeem.mode')->label(__('loyalty.admin.redeem_mode'))->inline()->required()->live()->columnSpanFull()
                    ->options(['value' => __('loyalty.admin.mode_value'), 'steps' => __('loyalty.admin.mode_steps')]),
                TextInput::make('loyalty.redeem.value.points')->label(__('loyalty.admin.value_points'))->integer()->minValue(1)->maxValue(1000)
                    ->live(debounce: 400)->visible(fn (Get $get): bool => $get('loyalty.redeem.mode') !== 'steps'),
                TextInput::make('loyalty.redeem.value.jod')->label(__('loyalty.admin.value_jod'))->numeric()->minValue(0.001)->maxValue(100)->step(0.001)->suffix('JOD')
                    ->live(debounce: 400)->visible(fn (Get $get): bool => $get('loyalty.redeem.mode') !== 'steps'),
                TextEntry::make('value_example')->label(__('loyalty.admin.example'))->columnSpanFull()
                    ->state(fn (Get $get): string => self::valueExample($get('loyalty.redeem.value.points'), $get('loyalty.redeem.value.jod')))
                    ->visible(fn (Get $get): bool => $get('loyalty.redeem.mode') !== 'steps'),
                Repeater::make('loyalty.redeem.steps')->label(__('loyalty.admin.steps'))->columnSpanFull()->columns(4)->live()
                    ->addActionLabel(__('loyalty.admin.add_step'))->defaultItems(0)->reorderable(false)
                    ->visible(fn (Get $get): bool => $get('loyalty.redeem.mode') === 'steps')
                    ->schema([
                        TextInput::make('points')->label(__('loyalty.admin.step_points'))->integer()->minValue(1)->maxValue(100000)->required(),
                        ToggleButtons::make('kind')->label(__('loyalty.admin.step_kind'))->inline()->required()->default('amount')->live()
                            ->options(['amount' => __('loyalty.admin.kind_amount'), 'percent' => __('loyalty.admin.kind_percent')]),
                        TextInput::make('amount')->label(__('loyalty.admin.step_amount'))->numeric()->minValue(0.05)->maxValue(1000)->step(0.05)
                            ->visible(fn (Get $get): bool => $get('kind') !== 'percent'),
                        TextInput::make('percent')->label(__('loyalty.admin.step_percent'))->integer()->minValue(1)->maxValue(100)
                            ->visible(fn (Get $get): bool => $get('kind') === 'percent'),
                        TextInput::make('max')->label(__('loyalty.admin.step_max'))->numeric()->minValue(0.05)->maxValue(1000)->step(0.05)
                            ->visible(fn (Get $get): bool => $get('kind') === 'percent'),
                    ]),
                TextInput::make('loyalty.redeem.min_points')->label(__('loyalty.admin.min_points'))->helperText(__('loyalty.admin.min_points_help'))->integer()->minValue(1)->maxValue(100000),
                TextInput::make('loyalty.redeem.max_share')->label(__('loyalty.admin.max_share'))->helperText(__('loyalty.admin.max_share_help'))->integer()->minValue(1)->maxValue(100)->suffix('%'),
                TextEntry::make('cost')->label(__('loyalty.admin.cost'))->columnSpanFull()
                    ->state(fn (Get $get): HtmlString => self::costsHtml([
                        'loyalty.earn.amount' => $get('loyalty.earn.amount'), 'loyalty.earn.points' => $get('loyalty.earn.points'),
                        'loyalty.redeem.mode' => $get('loyalty.redeem.mode'), 'loyalty.redeem.value.points' => $get('loyalty.redeem.value.points'),
                        'loyalty.redeem.value.jod' => $get('loyalty.redeem.value.jod'), 'loyalty.redeem.steps' => $get('loyalty.redeem.steps'),
                    ])),
            ]),

            Section::make(__('loyalty.admin.rewards_section'))->schema([
                Toggle::make('loyalty.rewards_enabled')->label(__('loyalty.admin.rewards_enabled'))->helperText(__('loyalty.admin.rewards_enabled_help')),
            ]),

            Section::make(__('loyalty.admin.log'))->collapsed()->schema([
                TextEntry::make('log')->hiddenLabel()->state(fn (): HtmlString => self::logHtml()),
            ]),
        ]);
    }
}
