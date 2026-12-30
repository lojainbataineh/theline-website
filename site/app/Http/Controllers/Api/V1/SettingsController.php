<?php

namespace App\Http\Controllers\Api\V1;

use App\Filament\Pages\Settings\AboutContent;
use App\Filament\Pages\Settings\BranchesContent;
use App\Filament\Pages\Settings\DeliverySettings;
use App\Filament\Pages\Settings\FooterContent;
use App\Filament\Pages\Settings\HeaderContent;
use App\Filament\Pages\Settings\HomeContent;
use App\Filament\Pages\Settings\HoursSettings;
use App\Filament\Pages\Settings\LegalContent;
use App\Filament\Pages\Settings\PaymentSettings;
use App\Filament\Pages\Settings\SettingsPage;
use App\Filament\Pages\Settings\StorefrontSettings;
use App\Filament\Pages\Settings\TimesSettings;
use App\Http\Controllers\Controller;
use App\Shop\ShopSettings;
use App\Shop\SiteContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The shop settings the web admin edits, by page: payments (payment methods and CliQ), storefront (tables, call the
 * waiter, per-person fee, pop-up texts, contact details) and delivery (delivery and pickup, distance bands, store
 * location), and the site's texts («محتوى الموقع», content_header … content_footer). Owner only (route middleware). The same keys, tidying and cross-field checks as the web pages
 * (SettingsPage::keys / prepareValues / checkValues), with the same field limits.
 */
class SettingsController extends Controller
{
    /** @var list<string> */
    public const GROUPS = ['payments', 'storefront', 'delivery', 'times', 'hours', 'content_header', 'content_home', 'content_about', 'content_branches', 'content_footer', 'content_legal'];

    /** @var array<string, class-string<SettingsPage>> */
    private const PAGES = [
        'payments' => PaymentSettings::class,
        'storefront' => StorefrontSettings::class,
        'delivery' => DeliverySettings::class,
        'times' => TimesSettings::class,
        'hours' => HoursSettings::class,
        'content_header' => HeaderContent::class,
        'content_home' => HomeContent::class,
        'content_about' => AboutContent::class,
        'content_branches' => BranchesContent::class,
        'content_footer' => FooterContent::class,
        'content_legal' => LegalContent::class,
    ];

    public function show(string $group): JsonResponse
    {
        return $this->current($group);
    }

    public function update(Request $request, string $group): JsonResponse
    {
        $page = self::PAGES[$group];
        $request->validate($this->rules($group));

        $values = $page::prepareValues(collect($page::keys())
            ->mapWithKeys(fn (string $key): array => [$key => $request->input($key)])
            ->all());

        if ($errors = $page::checkValues($values)) {
            throw ValidationException::withMessages(collect($errors)
                ->mapWithKeys(fn (string $message, string $field): array => [Str::after($field, 'data.') => $message])
                ->all());
        }

        ShopSettings::setMany($values);

        return $this->current($group);
    }

    private function current(string $group): JsonResponse
    {
        $page = self::PAGES[$group];

        return response()->json(array_filter([
            'group' => $group,
            'data' => Arr::undot(Arr::only(ShopSettings::current(), $page::keys())),
            // The site's own wording, shown under each text box: an empty box keeps it.
            'defaults' => str_starts_with($group, 'content_') ? SiteContent::defaults(Str::after($group, 'content_')) : null,
            // Saved as they are, but the owner should know (a gap between delivery bands)
            'warnings' => $page::warnings(Arr::only(ShopSettings::current(), $page::keys())) ?: null,
        ], fn ($value): bool => $value !== null));
    }

    /**
     * The web form's limits for each page (app/Filament/Pages/Settings).
     *
     * @return array<string, list<string>>
     */
    private function rules(string $group): array
    {
        if (str_starts_with($group, 'content_')) {
            return SiteContent::rules(Str::after($group, 'content_'));
        }

        if ($group === 'times') {
            return TimesSettings::RULES;
        }
        if ($group === 'hours') {
            return HoursSettings::RULES;
        }

        return match ($group) {
            'payments' => [
                'payments.cash.enabled' => ['required', 'boolean'],
                'payments.visa_on_delivery.enabled' => ['required', 'boolean'],
                'payments.cliq.enabled' => ['required', 'boolean'],
                'payments.cliq.alias' => ['nullable', 'required_if_accepted:payments.cliq.enabled', 'string', 'max:40'],
                'payments.cliq.account_name' => ['nullable', 'required_if_accepted:payments.cliq.enabled', 'string', 'max:150'],
            ],
            'storefront' => [
                'sales_units.call_waiter' => ['required', 'boolean'],
                'sales_units.per_person_fee' => ['required', 'numeric', 'min:0', 'max:20'],
                'sales_units.order_popup.title.ar' => ['nullable', 'string', 'max:120'],
                'sales_units.order_popup.title.en' => ['nullable', 'string', 'max:120'],
                'sales_units.order_popup.text.ar' => ['nullable', 'string', 'max:500'],
                'sales_units.order_popup.text.en' => ['nullable', 'string', 'max:500'],
                'sales_units.per_person_note.ar' => ['nullable', 'string', 'max:500'],
                'sales_units.per_person_note.en' => ['nullable', 'string', 'max:500'],
                'contact.phone' => ['required', 'string', 'max:20'],
                'contact.whatsapp' => ['required', 'url', 'max:255'],
                'contact.email' => ['required', 'email', 'max:255'],
                'contact.instagram' => ['nullable', 'url', 'max:255'],
                'contact.facebook' => ['nullable', 'url', 'max:255'],
                'contact.address.ar' => ['required', 'string', 'max:160'],
                'contact.address.en' => ['required', 'string', 'max:160'],
                'contact.hours.ar' => ['required', 'string', 'max:120'],
                'contact.hours.en' => ['required', 'string', 'max:120'],
            ],
            'delivery' => [
                'delivery.enabled' => ['required', 'boolean'],
                'pickup.enabled' => ['required', 'boolean'],
                'delivery.bands' => ['present', 'array', 'max:20'],
                'delivery.bands.*.from' => ['required', 'numeric', 'min:0', 'max:200'],
                'delivery.bands.*.to' => ['required', 'numeric', 'min:0.1', 'max:200'],
                'delivery.bands.*.fee' => ['required', 'numeric', 'min:0', 'max:100'],
                'delivery.min_order' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'delivery.origin.lat' => ['required', 'numeric', 'min:-90', 'max:90'],
                'delivery.origin.lng' => ['required', 'numeric', 'min:-180', 'max:180'],
                'delivery.origin.address' => ['nullable', 'string', 'max:200'],
            ],
        };
    }
}
