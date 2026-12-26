<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use App\Shop\CategoryRules;
use BackedEnum;
use Closure;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Menu categories: names, order on the menu and the home page, images, and hidden categories such as "offers".
 */
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.category.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.category.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.catalog');
    }

    /**
     * The one category form: the categories page and "New category" in the product form both use it. Its rules come
     * from App\Shop\CategoryRules, which the dashboard app's API uses too.
     */
    public static function form(Schema $schema): Schema
    {
        $rules = fn (string $field): Closure => fn (?Category $record): array => CategoryRules::rules($record)[$field];
        $image = CategoryRules::IMAGES;

        return $schema->columns(['default' => 1, 'sm' => 2])->components([
            TextInput::make('name_ar')->label(__('admin.common.name_ar'))->required()->maxLength(255)
                ->rules($rules('name_ar'))
                ->validationMessages(['unique' => CategoryRules::messages()['name_ar.unique']]),
            TextInput::make('name_en')->label(__('admin.common.name_en'))->required()->maxLength(255)
                ->rules($rules('name_en'))
                ->validationMessages(['unique' => CategoryRules::messages()['name_en.unique']])
                // A new category gets its link from the English name; an existing link is never changed.
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?Category $record): void {
                    if ($record === null && blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            TextInput::make('slug')->label(__('admin.category.slug'))->required()->maxLength(255)->rules($rules('slug')),
            Toggle::make('visible')->label(__('admin.category.visible'))->helperText(__('admin.category.visible_help'))->default(true)->inline(false),
            // A new category goes last on the menu unless the owner picks another place.
            TextInput::make('sort')->label(__('admin.common.sort'))->integer()->rules($rules('sort'))
                ->default(fn (): int => CategoryRules::nextSort()),
            TextInput::make('home_sort')->label(__('admin.category.home_sort'))->integer()->rules($rules('home_sort')),
            FileUpload::make('image')->label(__('admin.common.image'))
                ->disk('site_images')->directory(CategoryRules::IMAGE_DIRECTORY)->visibility('public')
                ->image()->maxSize($image['image']['max_kb'])->imageResizeMode('contain')->imageResizeTargetWidth((string) $image['image']['width']),
            FileUpload::make('image_tab')->label(__('admin.category.image_tab'))
                ->disk('site_images')->directory(CategoryRules::IMAGE_DIRECTORY)->visibility('public')
                ->image()->maxSize($image['image_tab']['max_kb'])->imageResizeMode('contain')->imageResizeTargetWidth((string) $image['image_tab']['width']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                ImageColumn::make('image_tab')->label('')->disk('site_images')->circular()->imageSize(36)->visibleFrom('md'),
                TextColumn::make('name')->label(__('admin.customer.name'))
                    ->state(fn (Category $record): string => $record->tr('name'))
                    ->description(fn (Category $record): string => app()->getLocale() === 'en' ? $record->name_ar : $record->name_en)
                    ->searchable(['name_ar', 'name_en']),
                TextColumn::make('section_products_count')->label(__('admin.category.products_count'))->counts('sectionProducts')->sortable()->visibleFrom('md'),
                TextColumn::make('sort')->label(__('admin.common.sort'))->sortable()->visibleFrom('md'),
                ToggleColumn::make('visible')->label(__('admin.category.visible')),
            ])
            ->filters([
                TernaryFilter::make('visible')->label(__('admin.category.visible')),
            ])
            ->recordActions([
                // One "⋮" button: the row still fits a phone (the web admin in the dashboard app).
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCategories::route('/'),
        ];
    }
}
