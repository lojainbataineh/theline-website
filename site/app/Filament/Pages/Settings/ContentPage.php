<?php

namespace App\Filament\Pages\Settings;

use App\Shop\ShopSettings;
use App\Shop\SiteContent;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

/**
 * One page of «محتوى الموقع» (App\Shop\SiteContent): the group's switches, then each text in Arabic and English with
 * the site's wording already in the box. A box saved unchanged (or empty) keeps the site's wording.
 */
abstract class ContentPage extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = null;

    /** The SiteContent group this page edits. */
    abstract public static function group(): string;

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.content');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.content.groups.'.static::group());
    }

    public static function getDefaultSlug(): string
    {
        return 'content/'.static::group();
    }

    public function getTitle(): string
    {
        return __('admin.content.groups.'.static::group());
    }

    public function getSubheading(): ?string
    {
        return __('admin.content.intro');
    }

    public static function keys(): array
    {
        return SiteContent::keys(static::group());
    }

    /**
     * The boxes open filled with what the site shows now: the shop's own text, else the site's wording.
     */
    public function mount(): void
    {
        $saved = Arr::only(ShopSettings::current(), static::keys());
        foreach (SiteContent::defaults(static::group()) as $key => $wording) {
            if (blank($saved[$key] ?? null)) {
                $saved[$key] = $wording;
            }
        }

        $this->form->fill(Arr::undot($saved));
    }

    public static function prepareValues(array $values): array
    {
        return SiteContent::prepare($values);
    }

    public function form(Schema $schema): Schema
    {
        $group = static::group();
        $sections = [];

        if ($switches = SiteContent::SWITCHES[$group] ?? []) {
            $sections[] = Section::make(__('admin.content.switches'))->columns(2)->schema(array_map(
                fn (string $switch): Toggle => Toggle::make("content.{$group}.{$switch}")
                    ->label(__("admin.content.fields.{$group}.{$switch}"))
                    ->helperText(__("admin.content.help.{$group}.{$switch}")),
                $switches,
            ));
        }

        foreach (SiteContent::GROUPS[$group] as $field => [$langKey, $max]) {
            $sections[] = Section::make(__("admin.content.fields.{$group}.{$field}"))->columns(2)->schema(array_map(
                fn (string $locale) => ($max > 120 ? Textarea::make("content.{$group}.{$field}.{$locale}")->rows(3) : TextInput::make("content.{$group}.{$field}.{$locale}"))
                    ->label(__('admin.content.in_'.$locale))
                    ->extraInputAttributes(['dir' => $locale === 'ar' ? 'rtl' : 'ltr'])
                    ->maxLength($max),
                SiteContent::LOCALES,
            ));
        }

        return $schema->statePath('data')->components($sections);
    }
}
