<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Messages from the contact page (platform: contact form submissions).
 */
class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    /** Right under «التقييمات», as in the app's side menu. */
    protected static ?int $navigationSort = 3;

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
        $unread = ContactMessage::unreadCount();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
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
            TextEntry::make('replied_at')->label(__('admin.contact.replied'))->dateTime('Y-m-d H:i')
                ->suffix(fn (ContactMessage $record): string => $record->replied_via ? ' · '.__('admin.contact.via.'.$record->replied_via) : '')
                ->placeholder(__('admin.contact.not_replied')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Unread first, then the read ones, the replied ones last; newest first in each
            ->defaultSort(fn (Builder $query) => $query->inboxOrder())
            ->columns([
                IconColumn::make('read_at')->label(__('admin.contact.read'))
                    ->state(fn (ContactMessage $record): bool => $record->read_at !== null)->boolean(),
                TextColumn::make('replied_via')->label(__('admin.contact.replied'))->badge()->color('success')
                    ->formatStateUsing(fn (string $state): string => __('admin.contact.via.'.$state))->placeholder('—'),
                TextColumn::make('full_name')->label(__('admin.contact.name'))
                    ->state(fn (ContactMessage $record): string => $record->first_name.' '.$record->last_name)
                    ->description(fn (ContactMessage $record): string => $record->email)
                    ->searchable(['first_name', 'last_name', 'email']),
                TextColumn::make('message')->label(__('admin.contact.message'))->limit(60)->wrap(),
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('read_at')->label(__('admin.contact.read'))->nullable(),
                TernaryFilter::make('replied_at')->label(__('admin.contact.replied'))->nullable(),
            ])
            ->recordActions([
                // Opening a message marks it read
                ViewAction::make()->mountUsing(function (ContactMessage $record, ?Schema $schema = null): void {
                    $record->markRead();
                    $schema?->fill();
                }),
                // The reply is written and sent in WhatsApp or the mail app; nothing is sent from here
                Action::make('replyWhatsapp')
                    ->label(__('admin.contact.reply_whatsapp'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                    ->visible(fn (ContactMessage $record): bool => $record->whatsappUrl() !== null)
                    ->url(fn (ContactMessage $record): ?string => $record->whatsappUrl(), shouldOpenInNewTab: true),
                Action::make('replyEmail')
                    ->label(__('admin.contact.reply_email'))
                    ->icon(Heroicon::OutlinedEnvelope)->color('info')
                    ->visible(fn (ContactMessage $record): bool => $record->mailtoUrl() !== null)
                    ->url(fn (ContactMessage $record): ?string => $record->mailtoUrl()),
                Action::make('markReplied')
                    ->label(__('admin.contact.mark_replied'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->visible(fn (ContactMessage $record): bool => $record->replied_at === null)
                    ->authorize(fn (ContactMessage $record): bool => auth()->user()->can('update', $record))
                    ->modalHeading(__('admin.contact.replied_q'))
                    ->modalWidth('md')
                    ->schema(fn (ContactMessage $record): array => [
                        ToggleButtons::make('via')->label(__('admin.contact.replied_how'))->inline()->required()
                            ->options(array_filter([
                                'whatsapp' => $record->whatsappUrl() !== null ? __('admin.contact.via.whatsapp') : null,
                                'email' => $record->mailtoUrl() !== null ? __('admin.contact.via.email') : null,
                            ]))
                            ->default($record->whatsappUrl() !== null ? 'whatsapp' : 'email'),
                    ])
                    ->action(fn (ContactMessage $record, array $data) => $record->markReplied($data['via'])),
                Action::make('markRead')
                    ->label(__('admin.contact.mark_read'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (ContactMessage $record): bool => $record->read_at === null)
                    ->authorize(fn (ContactMessage $record): bool => auth()->user()->can('update', $record))
                    ->action(fn (ContactMessage $record) => $record->markRead()),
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
