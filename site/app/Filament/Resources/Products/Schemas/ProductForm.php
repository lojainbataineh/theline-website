<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use App\Shop\Allergens;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

/**
 * The platform's product form: EN and AR name and description, prep time, several categories, image, price,
 * cost price, sale price, quantity, and options (checkbox, radio or select, each value with its own price).
 */
class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        $categoryName = fn (Category $record): string => $record->tr('name');

        return $schema->columns(3)->components([
            Grid::make(1)->columnSpan(['default' => 3, 'lg' => 2])->schema([
                Section::make(__('admin.product.main'))->columns(2)->schema([
                    TextInput::make('name_ar')->label(__('admin.common.name_ar'))->required()->maxLength(255),
                    TextInput::make('name_en')->label(__('admin.common.name_en'))->required()->maxLength(255),
                    Textarea::make('description_ar')->label(__('admin.common.description_ar'))->rows(3)->maxLength(2000),
                    Textarea::make('description_en')->label(__('admin.common.description_en'))->rows(3)->maxLength(2000),
                    Select::make('category_id')->label(__('admin.product.category'))
                        ->relationship('category', 'name_ar')
                        ->getOptionLabelFromRecordUsing($categoryName)
                        ->helperText(__('admin.product.category_help'))
                        ->preload()->searchable()
                        // "New category" opens the categories page's own form; the new one is chosen at once and
                        // the rest of the product form stays as typed. Only who may create a category sees it.
                        ->createOptionForm(fn (Schema $schema): Schema => CategoryResource::form($schema))
                        ->createOptionModalHeading(__('admin.category.new'))
                        ->createOptionAction(fn (Action $action): Action => $action
                            // A closure: given a string ability, Filament would check it against the page's model (Product).
                            ->authorize(fn (): bool => Gate::allows('create', Category::class))
                            ->label(__('admin.category.new'))
                            ->link()
                            ->color('primary')
                            ->modalWidth('lg')),
                    Select::make('categories')->label(__('admin.product.categories'))
                        ->relationship('categories', 'name_ar')
                        ->getOptionLabelFromRecordUsing($categoryName)
                        ->pivotData(['sort' => 999])
                        ->multiple()->preload(),
                    TextInput::make('slug')->label(__('admin.category.slug'))->required()->maxLength(255)->alphaDash()->unique(ignoreRecord: true),
                    TextInput::make('sku')->label(__('admin.product.sku'))->maxLength(255),
                ]),

                Section::make(__('admin.product.options'))->schema([
                    Repeater::make('optionGroups')->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort')
                        ->collapsible()
                        ->collapsed()
                        ->itemLabel(fn (array $state): ?string => $state['name_ar'] ?? null)
                        ->addActionLabel(__('admin.product.group'))
                        ->columns(4)
                        ->schema([
                            TextInput::make('name_ar')->label(__('admin.common.name_ar'))->required()->maxLength(255),
                            TextInput::make('name_en')->label(__('admin.common.name_en'))->required()->maxLength(255),
                            Select::make('type')->label(__('admin.product.group_type'))
                                ->options(__('admin.product.type'))
                                ->default('radio')->required()->selectablePlaceholder(false),
                            Toggle::make('required')->label(__('admin.product.required'))->inline(false),
                            Repeater::make('values')->label(__('admin.product.values'))
                                ->relationship()
                                ->orderColumn('sort')
                                ->addActionLabel(__('admin.product.value'))
                                ->columnSpanFull()
                                ->columns(3)
                                ->minItems(1)
                                ->schema([
                                    TextInput::make('name_ar')->label(__('admin.common.name_ar'))->required()->maxLength(255),
                                    TextInput::make('name_en')->label(__('admin.common.name_en'))->required()->maxLength(255),
                                    TextInput::make('price')->label(__('admin.product.value_price'))->numeric()->minValue(0)->maxValue(999)->step(0.05)->default(0)->required(),
                                ]),
                        ]),
                ]),
            ]),

            Grid::make(1)->columnSpan(['default' => 3, 'lg' => 1])->schema([
                Section::make(__('admin.product.pricing'))->schema([
                    TextInput::make('price')->label(__('admin.product.price'))->numeric()->minValue(0)->maxValue(999)->step(0.05)->required(),
                    TextInput::make('sale_price')->label(__('admin.product.sale_price'))->helperText(__('admin.product.sale_price_help'))
                        ->numeric()->minValue(0)->maxValue(999)->step(0.05)->lt('price'),
                    // Optional offer window (FEATURE-REVIEW item 11); empty = the sale price always applies
                    DateTimePicker::make('sale_starts_at')->label(__('admin.product.sale_starts'))->seconds(false)->native(false)
                        ->helperText(__('admin.product.sale_dates_help')),
                    DateTimePicker::make('sale_ends_at')->label(__('admin.product.sale_ends'))->seconds(false)->native(false)
                        ->after('sale_starts_at'),
                    TextInput::make('cost_price')->label(__('admin.product.cost_price'))->helperText(__('admin.product.cost_price_help'))
                        ->numeric()->minValue(0)->maxValue(999)->step(0.01),
                    TextInput::make('prep_time_min')->label(__('admin.product.prep'))->integer()->minValue(0)->maxValue(240),
                    // Calories and allergens (protocol Step 10, item 33): optional; shown on the item sheet only when filled in
                    TextInput::make('calories')->label(__('admin.product.calories'))->helperText(__('admin.product.calories_help'))
                        ->integer()->minValue(0)->maxValue(5000)->suffix(__('admin.product.kcal')),
                    TextInput::make('stock_qty')->label(__('admin.product.stock'))->integer()->minValue(0),
                    Toggle::make('available')->label(__('admin.product.available'))->default(true),
                    Toggle::make('listed_on_menu')->label(__('admin.product.listed'))->helperText(__('admin.product.listed_help'))->default(true),
                    TextInput::make('sort')->label(__('admin.common.sort'))->integer()->minValue(0)->maxValue(65535)->default(0),
                ]),
                // «معلومات الحساسية»: the allergens and a free-text note, all optional; the shop answers for them
                Section::make(__('admin.product.allergy_section'))->description(__('admin.product.allergy_section_help'))->schema([
                    CheckboxList::make('allergens')->label(__('admin.product.allergens'))->helperText(__('admin.product.allergens_help'))
                        ->options(Allergens::options())->columns(2)->columnSpanFull()
                        ->dehydrateStateUsing(fn (?array $state): ?array => Allergens::clean($state) ?: null),
                    Textarea::make('allergy_note_ar')->label(__('admin.product.allergy_note_ar'))->placeholder('قد يحتوي على آثار مكسرات')
                        ->rows(2)->maxLength(300)->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null),
                    Textarea::make('allergy_note_en')->label(__('admin.product.allergy_note_en'))->placeholder('May contain traces of nuts')
                        ->rows(2)->maxLength(300)->extraInputAttributes(['dir' => 'ltr'])
                        ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null),
                ]),
                Section::make(__('admin.common.image'))->schema([
                    FileUpload::make('image')->hiddenLabel()->helperText(__('admin.product.image_help'))
                        ->disk('site_images')->directory('images/uploads/products')->visibility('public')
                        ->image()->maxSize(4096)->imageResizeMode('contain')->imageResizeTargetWidth('640'),
                ]),
            ]),
        ]);
    }
}
