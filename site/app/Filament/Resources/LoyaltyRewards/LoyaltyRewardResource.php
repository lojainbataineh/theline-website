<?php

namespace App\Filament\Resources\LoyaltyRewards;

use App\Enums\RewardType;
use App\Filament\Resources\LoyaltyRewards\Pages\ManageLoyaltyRewards;
use App\Models\LoyaltyReward;
use App\Shop\Loyalty\RewardRules;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * Loyalty rewards (FEATURE-REVIEW item 13): create, edit, order (drag) and stop. Only an owner with the "manage
 * loyalty" permission (LoyaltyRewardPolicy). A reward used on an order can be stopped but not deleted.
 */
class LoyaltyRewardResource extends Resource
{
    protected static ?string $model = LoyaltyReward::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('loyalty.admin.reward');
    }

    public static function getPluralModelLabel(): string
    {
        return __('loyalty.admin.rewards');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.loyalty');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->label(__('loyalty.admin.type'))->required()->live()->selectablePlaceholder(false)
                ->options(fn (?LoyaltyReward $record): array => collect(RewardRules::types($record))
                    ->mapWithKeys(fn (string $type): array => [$type => RewardType::from($type)->label()])->all())
                ->default(RewardType::Discount->value)
                ->helperText(__('loyalty.admin.type_help')),
            TextInput::make('points')->label(__('loyalty.admin.points_needed'))->helperText(__('loyalty.admin.points_needed_help'))
                ->integer()->minValue(1)->maxValue(100000)->required(),
            TextInput::make('discount_fils')->label(__('loyalty.admin.discount'))->helperText(__('loyalty.admin.discount_help'))
                ->numeric()->minValue(0.05)->maxValue(1000)->step(0.05)->suffix('JOD')
                ->formatStateUsing(fn (?int $state): ?string => $state === null ? null : number_format($state / 1000, 2, '.', ''))
                ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) round(round((float) $state, 2) * 1000) : null)
                ->required(fn (Get $get): bool => self::typeOf($get) === RewardType::Discount)
                ->visible(fn (Get $get): bool => self::typeOf($get) === RewardType::Discount),
            Select::make('product_id')->label(__('loyalty.admin.product'))->helperText(__('loyalty.admin.product_help'))
                ->relationship('product', 'name_ar', fn ($query) => $query->where('available', true)->where('listed_on_menu', true))
                ->searchable()->preload()
                ->required(fn (Get $get): bool => self::typeOf($get) === RewardType::FreeItem)
                ->visible(fn (Get $get): bool => self::typeOf($get) === RewardType::FreeItem),
            TextInput::make('name_ar')->label(__('loyalty.admin.name_ar'))->placeholder('قهوة مجانية')->required()->maxLength(80),
            TextInput::make('name_en')->label(__('loyalty.admin.name_en'))->placeholder('Free coffee')->maxLength(80),
            Textarea::make('text_ar')->label(__('loyalty.admin.text_ar'))->rows(2)->maxLength(300),
            Textarea::make('text_en')->label(__('loyalty.admin.text_en'))->rows(2)->maxLength(300),
            DatePicker::make('ends_on')->label(__('loyalty.admin.ends_on'))->helperText(__('loyalty.admin.ends_on_help'))->native(false)->minDate(today()),
            TextInput::make('per_customer_limit')->label(__('loyalty.admin.limit'))->helperText(__('loyalty.admin.limit_help'))
                ->integer()->minValue(1)->maxValue(1000),
            FileUpload::make('image')->label(__('loyalty.admin.image'))->helperText(__('loyalty.admin.image_help'))
                ->disk('site_images')->directory('images/uploads/rewards')->visibility('public')
                ->image()->maxSize(4096)->imageResizeMode('contain')->imageResizeTargetWidth('640'),
            Toggle::make('active')->label(__('loyalty.admin.active'))->helperText(__('loyalty.admin.active_help'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                ImageColumn::make('image')->label('')->disk('site_images')->imageSize(40)->visibleFrom('md'),
                TextColumn::make('name_ar')->label(__('loyalty.admin.name'))->weight('bold')
                    ->description(fn (LoyaltyReward $record): string => $record->type->label()),
                TextColumn::make('points')->label(__('loyalty.admin.points_needed'))->badge(),
                TextColumn::make('ends_on')->label(__('loyalty.admin.ends_on'))->date('Y-m-d')->placeholder('—')->visibleFrom('md'),
                TextColumn::make('orders_count')->label(__('loyalty.admin.used'))->counts('orders')->visibleFrom('md'),
                ToggleColumn::make('active')->label(__('loyalty.admin.active')),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->mutateDataUsing(fn (array $data, LoyaltyReward $record): array => self::tidy($data, $record)),
                    DeleteAction::make(),
                ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function tidy(array $data, ?LoyaltyReward $record = null): array
    {
        return RewardRules::tidy($data, $record);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLoyaltyRewards::route('/'),
        ];
    }

    private static function typeOf(Get $get): ?RewardType
    {
        $type = $get('type');

        return $type instanceof RewardType ? $type : RewardType::tryFrom((string) $type);
    }
}
