<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Shop\Money;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        // Products per category, counted once for every section header (not once per section).
        $counts = null;
        $countOf = function (?int $categoryId) use (&$counts): int {
            $counts ??= Product::query()->toBase()->selectRaw('category_id, count(*) as total')->groupBy('category_id')->pluck('total', 'category_id');

            return (int) ($counts[$categoryId ?? ''] ?? 0);
        };

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('category'))
            // One section per category in the storefront menu's order (sort, then id), then "No category" last.
            // Each section is whole: the list is not paginated, so a category is never split across pages.
            ->groups([
                Group::make('category_id')
                    ->label(__('admin.product.category'))
                    ->titlePrefixedWithLabel(false)
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn (Product $record): string => $record->category?->tr('name') ?? __('admin.category.none'))
                    ->getDescriptionFromRecordUsing(fn (Product $record): HtmlString => self::sectionDescription($record->category_id, $countOf($record->category_id)))
                    ->orderQueryUsing(fn (Builder $query): Builder => $query
                        ->orderByRaw('products.category_id is null')
                        ->orderBy(Category::query()->select('sort')->whereColumn('categories.id', 'products.category_id'))
                        ->orderBy('products.category_id')),
            ])
            ->defaultGroup('category_id')
            ->groupingSettingsHidden()
            ->collapsedGroupsByDefault()
            ->paginated(false)
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('products.sort')->orderBy('products.id'))
            ->columns([
                ImageColumn::make('image')->label('')->disk('site_images')->imageSize(48)->visibleFrom('md'),
                TextColumn::make('name')->label(__('admin.customer.name'))
                    ->state(fn (Product $record): string => $record->tr('name'))
                    ->description(fn (Product $record): string => '#'.$record->id.' · '.$record->category?->tr('name'))
                    ->searchable(['name_ar', 'name_en', 'slug'])
                    ->wrap(),
                TextColumn::make('price')->label(__('admin.product.price'))
                    ->formatStateUsing(fn ($state): string => Money::format((float) $state))
                    ->description(fn (Product $record): ?string => $record->sale_price !== null ? __('admin.product.sale_price').': '.Money::format((float) $record->sale_price) : null)
                    ->sortable(),
                TextColumn::make('option_groups_count')->label(__('admin.product.options'))->counts('optionGroups')->toggleable()->visibleFrom('md'),
                ToggleColumn::make('available')->label(__('admin.product.available')),
                ToggleColumn::make('listed_on_menu')->label(__('admin.product.listed'))->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('category_id')->label(__('admin.product.category'))
                    ->relationship('category', 'name_ar')
                    ->getOptionLabelFromRecordUsing(fn (Category $record): string => $record->tr('name'))
                    ->preload(),
                TernaryFilter::make('available')->label(__('admin.product.available')),
                TernaryFilter::make('listed_on_menu')->label(__('admin.product.listed')),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * The section header's second line: how many products the category has, and a link that opens the product form
     * with this category already chosen.
     */
    private static function sectionDescription(?int $categoryId, int $count): HtmlString
    {
        $text = e(trans_choice('admin.category.count', $count, ['count' => $count]));

        if (! ProductResource::canCreate()) {
            return new HtmlString($text);
        }

        $url = ProductResource::getUrl('create', $categoryId ? ['category_id' => $categoryId] : []);

        return new HtmlString($text.' · <a href="'.e($url).'" x-on:click.stop class="fi-link fi-color-primary font-semibold" style="color: var(--primary-500)">'
            .e(__('admin.product.new_in_category')).'</a>');
    }
}
