<?php

namespace App\Filament\Resources\SalesUnits;

use App\Enums\SalesUnitKind;
use App\Filament\Resources\SalesUnits\Pages\ManageSalesUnits;
use App\Models\SalesUnit;
use App\Shop\QrCode;
use BackedEnum;
use Filament\Actions\Action;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Sales units (platform level on Baianati Platform): the shop's tables ("TABLE 7", «طاولة 7 (#7)») and street (car)
 * units, each with its QR link in the platform's format (/?table=…&source=qr).
 */
class SalesUnitResource extends Resource
{
    protected static ?string $model = SalesUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.sales_unit.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.sales_unit.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.shop');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Select::make('kind')->label(__('admin.sales_unit.kind'))
                ->options(SalesUnitKind::class)->required()->live()->selectablePlaceholder(false)
                ->default(SalesUnitKind::Table->value),
            TextInput::make('number')->label(__('admin.sales_unit.number'))
                ->integer()->minValue(1)->maxValue(999)->required()->live(onBlur: true)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('kind', $get('kind')))
                ->validationMessages(['unique' => __('admin.sales_unit.exists')]),
            Toggle::make('active')->label(__('admin.common.active'))->default(true)->inline(false),
            TextInput::make('preview_code')->label(__('admin.sales_unit.code'))
                ->dehydrated(false)->disabled()
                ->placeholder(fn (Get $get): ?string => self::preview($get, 'code')),
            TextInput::make('preview_name')->label(__('admin.sales_unit.name'))
                ->dehydrated(false)->disabled()->columnSpan(2)
                ->placeholder(fn (Get $get): ?string => self::preview($get, 'name')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('number')
            ->modifyQueryUsing(fn ($query) => $query->orderBy('kind'))
            ->columns([
                TextColumn::make('label')->label(__('admin.sales_unit.name'))
                    ->state(fn (SalesUnit $record): string => $record->label())
                    ->description(fn (SalesUnit $record): ?string => $record->name === $record->label() ? null : $record->name)
                    ->weight('bold'),
                TextColumn::make('kind')->label(__('admin.sales_unit.kind'))->badge()->color('gray'),
                TextColumn::make('code')->label(__('admin.sales_unit.code'))->fontFamily('mono')->searchable()->visibleFrom('md'),
                TextColumn::make('link')->label(__('admin.sales_unit.link'))
                    ->state(fn (SalesUnit $record): string => $record->qrUrl())
                    ->copyable()->fontFamily('mono')->size('xs')->limit(40)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('orders_count')->label(__('admin.sales_unit.orders_count'))->counts('orders')->sortable()->visibleFrom('md'),
                ToggleColumn::make('active')->label(__('admin.common.active')),
            ])
            ->filters([
                SelectFilter::make('kind')->label(__('admin.sales_unit.kind'))->options(SalesUnitKind::class),
            ])
            ->recordActions([
                Action::make('qr')
                    ->label(__('admin.sales_unit.qr'))
                    ->icon(Heroicon::OutlinedQrCode)
                    ->modalHeading(fn (SalesUnit $record): string => $record->label())
                    ->modalContent(fn (SalesUnit $record) => view('filament.sales-unit-qr', [
                        'unit' => $record,
                        'url' => $record->qrUrl(),
                        'svg' => QrCode::svg($record->qrUrl()),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('admin.common.close'))
                    ->extraModalFooterActions(fn (SalesUnit $record): array => [
                        Action::make('download')
                            ->label(__('admin.sales_unit.qr_download'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->url(route('ops.qr.download', $record)),
                    ]),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSalesUnits::route('/'),
        ];
    }

    private static function preview(Get $get, string $part): ?string
    {
        $kind = SalesUnitKind::tryFrom((string) ($get('kind') instanceof SalesUnitKind ? $get('kind')->value : $get('kind')));
        $number = (int) $get('number');

        if (! $kind || $number < 1) {
            return null;
        }

        return $part === 'code' ? $kind->code($number) : $kind->unitName($number);
    }
}
