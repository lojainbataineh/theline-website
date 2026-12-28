<?php

namespace App\Filament\Resources\OrderRatings\Pages;

use App\Filament\Resources\OrderRatings\OrderRatingResource;
use App\Models\OrderRating;
use Filament\Resources\Pages\ManageRecords;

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
}
