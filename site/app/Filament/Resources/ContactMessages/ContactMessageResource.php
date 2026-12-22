<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Messages from the contact page (platform: contact form submissions).
 */
class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.contact.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.contact.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.reports');
    }

    public static function getNavigationBadge(): ?string
    {
        $unread = ContactMessage::whereNull('read_at')->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextEntry::make('full_name')->label(__('admin.contact.name'))
                ->state(fn (ContactMessage $record): string => $record->first_name.' '.$record->last_name),
            TextEntry::make('email')->label(__('admin.contact.email'))->url(fn (ContactMessage $record): string => 'mailto:'.$record->email)->copyable(),
            TextEntry::make('phone')->label(__('admin.contact.phone'))->placeholder('—'),
            TextEntry::make('message')->label(__('admin.contact.message'))->columnSpanFull()->prose(),
            TextEntry::make('created_at')->label(__('admin.common.created_at'))->dateTime('Y-m-d H:i'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                IconColumn::make('read_at')->label(__('admin.contact.read'))
                    ->state(fn (ContactMessage $record): bool => $record->read_at !== null)->boolean(),
                TextColumn::make('full_name')->label(__('admin.contact.name'))
                    ->state(fn (ContactMessage $record): string => $record->first_name.' '.$record->last_name)
                    ->description(fn (ContactMessage $record): string => $record->email)
                    ->searchable(['first_name', 'last_name', 'email']),
                TextColumn::make('message')->label(__('admin.contact.message'))->limit(60)->wrap(),
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('read_at')->label(__('admin.contact.read'))->nullable(),
            ])
            ->recordActions([
                ViewAction::make()->after(fn (ContactMessage $record) => $record->read_at ?? $record->update(['read_at' => now()])),
                Action::make('markRead')
                    ->label(__('admin.contact.mark_read'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (ContactMessage $record): bool => $record->read_at === null)
                    ->authorize(fn (ContactMessage $record): bool => auth()->user()->can('update', $record))
                    ->action(fn (ContactMessage $record) => $record->update(['read_at' => now()])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContactMessages::route('/'),
        ];
    }
}
