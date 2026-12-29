<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\LoyaltyEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A customer's points record, newest first (FEATURE-REVIEW item 13). Read only: rows are never edited; manual
 * changes are added with the "Change points" action on the customer page.
 */
class LoyaltyEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'loyaltyEntries';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('loyalty.admin.history');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['order', 'user']))
            ->recordUrl(fn (LoyaltyEntry $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null)
            ->columns([
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->dateTime('Y-m-d H:i'),
                TextColumn::make('type')->label(__('loyalty.admin.entry_type'))->badge(),
                TextColumn::make('points')->label(__('loyalty.admin.points_col'))->weight('bold')
                    ->formatStateUsing(fn (int $state): string => ($state > 0 ? '+' : '').$state),
                TextColumn::make('order.number')->label(__('admin.order.number'))->formatStateUsing(fn ($state): string => '#'.$state)->placeholder('—'),
                TextColumn::make('reason')->label(__('loyalty.admin.reason'))->placeholder('—')->wrap()->visibleFrom('md'),
                TextColumn::make('user.name')->label(__('loyalty.admin.by'))->placeholder('—')->visibleFrom('md'),
            ]);
    }
}
