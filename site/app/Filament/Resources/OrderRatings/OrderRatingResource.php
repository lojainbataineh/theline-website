<?php

namespace App\Filament\Resources\OrderRatings;

use App\Enums\RatingStatus;
use App\Filament\Resources\OrderRatings\Pages\ManageOrderRatings;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\OrderRating;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Customers' ratings of their completed orders (FEATURE-REVIEW item 4; platform "order reviews"), for the owner;
 * 1 and 2 stars are marked. A new rating waits for approval; approved ones show on «نبذة عنا» with the customer's
 * first name only; hidden ones stay here. The customer's words are never edited.
 */
class OrderRatingResource extends Resource
{
    protected static ?string $model = OrderRating::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    /** «التقييمات» then «رسائل العملاء» right under it, as in the app's side menu. */
    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.rating.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.rating.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.reports');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = OrderRating::pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            // Waiting for a decision first, then the others; newest first in each
            ->defaultSort(fn (Builder $query) => $query->inboxOrder())
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order'))
            ->columns([
                TextColumn::make('stars')->label(__('admin.rating.stars'))
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state))
                    ->color(fn (OrderRating $record): string => $record->isLow() ? 'danger' : 'warning')
                    ->sortable(),
                TextColumn::make('reasons')->label(__('admin.rating.reasons'))
                    ->state(fn (OrderRating $record): string => implode('، ', $record->reasonLabels()))->placeholder('—'),
                TextColumn::make('comment')->label(__('admin.rating.comment'))->limit(80)->wrap()->placeholder('—'),
                TextColumn::make('order.number')->label(__('admin.rating.order'))
                    ->formatStateUsing(fn ($state): string => '#'.$state)
                    ->description(fn (OrderRating $record): string => (string) $record->order?->customer_name)
                    ->url(fn (OrderRating $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                TextColumn::make('status')->label(__('admin.rating.status'))->badge(),
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->since()->sortable(),
            ])
            ->recordActions([
                Action::make('approve')->label(__('admin.rating.approve'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (OrderRating $record): bool => $record->status !== RatingStatus::Approved && auth()->user()->can('moderate', $record))
                    ->action(fn (OrderRating $record) => $record->moveTo(RatingStatus::Approved, auth()->user())),
                Action::make('hide')->label(__('admin.rating.hide'))->icon(Heroicon::OutlinedEyeSlash)->color('gray')
                    ->visible(fn (OrderRating $record): bool => $record->status !== RatingStatus::Hidden && auth()->user()->can('moderate', $record))
                    ->action(fn (OrderRating $record) => $record->moveTo(RatingStatus::Hidden, auth()->user())),
            ])
            ->filters([
                Filter::make('low')->label(__('admin.rating.low_only'))->query(fn (Builder $query) => $query->where('stars', '<=', OrderRating::LOW)),
                SelectFilter::make('stars')->label(__('admin.rating.stars'))->options(array_combine(range(1, 5), array_map(fn (int $n): string => str_repeat('★', $n), range(1, 5)))),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOrderRatings::route('/'),
        ];
    }
}
