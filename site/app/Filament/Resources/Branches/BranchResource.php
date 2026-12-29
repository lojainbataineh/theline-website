<?php

namespace App\Filament\Resources\Branches;

use App\Filament\Resources\Branches\Pages\ManageBranches;
use App\Models\Branch;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/**
 * «فروعنا»: the shop's branches on the site's branches page (Baianati Platform had the page, admin-audit.md). The Line
 * starts with its one branch in Irbid. Owner only (BranchPolicy).
 */
class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('admin.branch.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.branch.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.content');
    }

    public static function form(Schema $schema): Schema
    {
        $rules = Branch::rules();

        return $schema->columns(2)->components([
            TextInput::make('name_ar')->label(__('admin.branch.name_ar'))->placeholder('ذا لاين كوفي هاوس — إربد')->required()->maxLength(120),
            TextInput::make('name_en')->label(__('admin.branch.name_en'))->placeholder('The Line Coffee House — Irbid')->maxLength(120),
            TextInput::make('address_ar')->label(__('admin.branch.address_ar'))->required()->maxLength(200),
            TextInput::make('address_en')->label(__('admin.branch.address_en'))->maxLength(200),
            TextInput::make('hours_ar')->label(__('admin.branch.hours_ar'))->placeholder('10:00 – 22:00')->maxLength(120),
            TextInput::make('hours_en')->label(__('admin.branch.hours_en'))->placeholder('10:00 – 22:00')->maxLength(120),
            TextInput::make('phone')->label(__('admin.branch.phone'))->tel()->maxLength(20)->rules($rules['phone']),
            TextInput::make('sort')->label(__('admin.common.sort'))->integer()->minValue(0)->maxValue(9999)->default(fn (): int => (int) Branch::max('sort') + 1),
            TextInput::make('map_url')->label(__('admin.branch.map_url'))->helperText(__('admin.branch.map_url_help'))->url()->prefixIcon('heroicon-o-map-pin')->extraInputAttributes(['dir' => 'ltr'])->rules($rules['map_url'])->columnSpanFull(),
            FileUpload::make('image')->label(__('admin.common.image'))
                ->disk('site_images')->directory('images/uploads/branches')->visibility('public')
                ->image()->maxSize(4096)->imageResizeMode('contain')->imageResizeTargetWidth('1280'),
            Toggle::make('active')->label(__('admin.branch.active'))->helperText(__('admin.branch.active_help'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                ImageColumn::make('image')->label('')->disk('site_images')->square()->size(48),
                TextColumn::make('name_ar')->label(__('admin.branch.name'))->weight('bold')
                    ->description(fn (Branch $record): string => $record->address_ar),
                TextColumn::make('hours_ar')->label(__('admin.branch.hours'))->placeholder('—')->visibleFrom('md'),
                TextColumn::make('phone')->label(__('admin.branch.phone'))->placeholder('—')->visibleFrom('md'),
                ToggleColumn::make('active')->label(__('admin.branch.active')),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBranches::route('/'),
        ];
    }
}
