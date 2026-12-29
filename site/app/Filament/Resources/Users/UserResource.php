<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Team accounts with two roles: owner (everything) and staff (orders and the live screen only).
 * The same accounts sign in to the live orders screen and the dashboard app.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function getModelLabel(): string
    {
        return __('admin.user.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.user.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.team');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotNull('role');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(__('admin.user.name'))->required()->maxLength(80),
            TextInput::make('email')->label(__('admin.user.email'))->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('role')->label(__('admin.user.role'))->helperText(fn (?User $record): string => self::locksRole($record) ? __('admin.user.self') : __('admin.user.role_help'))
                ->options(UserRole::class)->required()->default(UserRole::Staff->value)->selectablePlaceholder(false)
                ->disabled(fn (?User $record): bool => self::locksRole($record))->live(),
            Select::make('locale')->label(__('admin.user.locale'))
                ->options(['ar' => 'العربية', 'en' => 'English'])->default('ar')->required()->selectablePlaceholder(false),
            Toggle::make('manage_loyalty')->label(__('admin.user.manage_loyalty'))
                ->helperText(__('admin.user.manage_loyalty_help'))->default(false)
                ->visible(fn (Get $get, ?User $record): bool => ($get('role') instanceof UserRole ? $get('role') : UserRole::tryFrom((string) ($get('role') ?? $record?->role?->value))) === UserRole::Owner)
                ->columnSpanFull(),
            TextInput::make('password')->label(__('admin.user.password'))
                ->password()->revealable()
                ->required(fn (?User $record): bool => $record === null)
                ->minLength(10)->maxLength(255)
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(__('admin.user.password_help'))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.user.name'))->searchable()->weight('bold'),
                TextColumn::make('email')->label(__('admin.user.email'))->searchable()->visibleFrom('md'),
                TextColumn::make('role')->label(__('admin.user.role'))->badge(),
                IconColumn::make('manage_loyalty')->label(__('admin.user.manage_loyalty'))->boolean()->visibleFrom('md'),
                TextColumn::make('locale')->label(__('admin.user.locale'))->formatStateUsing(fn (string $state): string => $state === 'en' ? 'English' : 'العربية')->visibleFrom('md'),
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->date('Y-m-d')->toggleable(isToggledHiddenByDefault: true),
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
            'index' => ManageUsers::route('/'),
        ];
    }

    /**
     * Nobody changes their own role, and the last owner stays an owner, so the shop is never locked out.
     */
    private static function locksRole(?User $record): bool
    {
        if ($record === null) {
            return false;
        }

        return $record->is(auth()->user())
            || ($record->role === UserRole::Owner && User::where('role', UserRole::Owner)->count() <= 1);
    }
}
