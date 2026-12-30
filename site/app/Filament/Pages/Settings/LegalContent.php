<?php

namespace App\Filament\Pages\Settings;

use App\Shop\LegalText;
use App\Shop\ShopSettings;
use App\Shop\SiteContent;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

/**
 * «الشروط والأحكام»: the terms, the privacy policy and the cancellation and refund policy as the site shows them, in Arabic and English, for the owner to
 * edit. A box left as the automatic text stays automatic (it keeps following the shop's settings); an edited box is
 * shown instead. Changing the terms gives them a new version (the date), saved with every new order.
 */
class LegalContent extends ContentPage
{
    protected static ?int $navigationSort = 6;

    public static function group(): string
    {
        return 'legal';
    }

    public function getSubheading(): ?string
    {
        return __('admin.content.legal_intro');
    }

    public function mount(): void
    {
        $saved = Arr::only(ShopSettings::current(), static::keys());
        foreach (SiteContent::defaults('legal') as $key => $automatic) {
            if (blank($saved[$key] ?? null)) {
                $saved[$key] = $automatic;
            }
        }

        $this->form->fill(Arr::undot($saved));
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];
        foreach (['terms', 'privacy', 'refunds'] as $page) {
            $sections[] = Section::make(__('admin.content.fields.legal.'.$page))->columns(2)->schema(array_map(
                fn (string $locale) => Textarea::make("content.legal.{$page}.{$locale}")
                    ->label(__('admin.content.in_'.$locale))
                    ->rows(24)
                    ->extraInputAttributes(['dir' => $locale === 'ar' ? 'rtl' : 'ltr'])
                    ->maxLength(20000),
                SiteContent::LOCALES,
            ));
        }

        return $schema->statePath('data')->components($sections);
    }

    /**
     * An untouched box is saved empty (automatic); new terms get today's date as their version.
     */
    public static function prepareValues(array $values): array
    {
        return self::prepareLegal($values);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function prepareLegal(array $values): array
    {
        $values = SiteContent::prepare($values);
        foreach ($values as $key => $value) {
            [, , $page, $locale] = explode('.', $key);
            if (LegalText::isAutomatic($page, $locale, $value)) {
                $values[$key] = '';
            }
        }

        $termsChanged = collect(['terms', 'refunds'])->crossJoin(SiteContent::LOCALES)->contains(
            fn (array $pair): bool => array_key_exists("content.legal.{$pair[0]}.{$pair[1]}", $values)
                && $values["content.legal.{$pair[0]}.{$pair[1]}"] !== (string) config("shop.content.legal.{$pair[0]}.{$pair[1]}"),
        );
        if ($termsChanged) {
            $values['legal.terms_version'] = now()->toDateString();
        }

        return $values;
    }
}
