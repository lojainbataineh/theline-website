<?php

namespace Database\Seeders;

use App\Enums\SalesUnitKind;
use App\Models\SalesUnit;
use Illuminate\Database\Seeder;

/**
 * Sales units from source/admin-audit.md: tables 1–22 ("TABLE <n>", unit name "طاولة <n> (#<n>)"). No street (car)
 * units are set up on the platform, so none are made; config('shop.sales_units.street_units') adds them.
 */
class SalesUnitSeeder extends Seeder
{
    public function run(): void
    {
        $counts = [
            [SalesUnitKind::Table, (int) config('shop.sales_units.tables')],
            [SalesUnitKind::Street, (int) config('shop.sales_units.street_units')],
        ];

        foreach ($counts as [$kind, $count]) {
            for ($number = 1; $number <= $count; $number++) {
                SalesUnit::firstOrCreate(
                    ['kind' => $kind, 'number' => $number],
                    SalesUnit::identity($kind, $number) + ['active' => true],
                );
            }
        }
    }
}
