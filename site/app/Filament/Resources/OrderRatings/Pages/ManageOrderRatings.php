<?php

namespace App\Filament\Resources\OrderRatings\Pages;

use App\Enums\RatingStatus;
use App\Filament\Resources\OrderRatings\OrderRatingResource;
use App\Models\OrderRating;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageOrderRatings extends ManageRecords
{
    protected static string $resource = OrderRatingResource::class;

    public function getSubheading(): ?string
    {
        $last = OrderRating::lastDays(30);

        return $last['average'] === null
            ? __('admin.rating.none_30')
            : __('admin.rating.summary_30', ['avg' => $last['average'], 'count' => $last['count'], 'low' => $last['low']]);
    }

    /**
     * «جميع التقييمات»، «بانتظار الموافقة»، «معتمدة»، «مخفية», each with its count.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = OrderRating::statusCounts();
        $tabs = ['all' => Tab::make(__('admin.rating.tabs.all'))->badge($counts['all'])];

        foreach (RatingStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make(__('admin.rating.tabs.'.$status->value))
                ->badge($counts[$status->value])
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value));
        }

        return $tabs;
    }
}
