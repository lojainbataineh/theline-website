<?php

namespace App\Filament\Pages\Settings;

use App\Shop\ShopSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

/**
 * A web-admin page that edits some of the shop settings (App\Shop\ShopSettings::EDITABLE). Owner only.
 *
 * @property-read Schema $form
 */
abstract class SettingsPage extends Page
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = null;

    /**
     * The settings keys (under "shop.") this page edits.
     *
     * @return list<string>
     */
    abstract public static function keys(): array;

    /**
     * Tidy the values before they are checked and saved.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function prepareValues(array $values): array
    {
        return $values;
    }

    /**
     * Checks across fields, as messages keyed by field path (data.…).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    public static function checkValues(array $values): array
    {
        return [];
    }

    /**
     * Things the owner should know about values that are saved as they are (a gap between delivery bands).
     *
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public static function warnings(array $values): array
    {
        return [];
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.shop');
    }

    public function mount(): void
    {
        $this->form->fill(Arr::undot(Arr::only(ShopSettings::current(), static::keys())));
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('admin.common.save'))->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();
        $values = static::prepareValues(collect(static::keys())->mapWithKeys(fn (string $key): array => [$key => Arr::get($state, $key)])->all());

        if ($errors = static::checkValues($values)) {
            foreach ($errors as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        $before = Arr::only(ShopSettings::current(), static::keys());
        ShopSettings::setMany($values);
        static::saved($before, $values, 'admin');

        Notification::make()->success()->title(__('admin.common.saved'))->send();

        foreach (static::warnings($values) as $warning) {
            Notification::make()->warning()->title($warning)->persistent()->send();
        }
    }

    /**
     * After a save, with the values before and after (a page may log them).
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function saved(array $before, array $after, string $source): void {}
}
