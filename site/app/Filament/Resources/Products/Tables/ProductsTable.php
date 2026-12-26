<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Category;
use App\Models\Product;
use App\Shop\Money;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id')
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
}
