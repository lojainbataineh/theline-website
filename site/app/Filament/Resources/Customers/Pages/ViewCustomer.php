<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Shop\Loyalty\Points;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Only an owner with the "manage loyalty" permission; the reason is required (FEATURE-REVIEW item 13)
            Action::make('adjustPoints')
                ->label(__('loyalty.admin.adjust'))
                ->icon('heroicon-o-plus-circle')
                ->visible(fn (): bool => (bool) auth()->user()?->canManageLoyalty())
                ->modalDescription(fn (Customer $record): string => __('loyalty.admin.adjust_intro', ['n' => Points::balance($record)]))
                ->fillForm(fn (): array => ['key' => (string) Str::uuid()])
                ->schema([
                    Hidden::make('key'),
                    TextInput::make('points')->label(__('loyalty.admin.adjust_points'))->helperText(__('loyalty.admin.adjust_points_help'))
                        ->integer()->required()->minValue(-100000)->maxValue(100000)->notIn([0]),
                    Textarea::make('reason')->label(__('loyalty.admin.reason'))->helperText(__('loyalty.admin.reason_help'))->required()->maxLength(300),
                ])
                ->action(function (array $data, Customer $record, Action $action): void {
                    abort_unless(auth()->user()?->canManageLoyalty(), 403);

                    try {
                        Points::adjust($record, (int) $data['points'], (string) $data['reason'], auth()->user(), (string) $data['key']);
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
                        $action->halt();
                    }

                    Notification::make()->success()->title(__('loyalty.admin.adjusted', ['n' => Points::balance($record)]))->send();
                }),
        ];
    }
}
