<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database: The Line's catalogue from data/menu.json the table sales units, and in local builds
     * a team account for the live orders screen.
     */
    public function run(): void
    {
        $this->call([CatalogSeeder::class, SalesUnitSeeder::class, DevStaffSeeder::class]);
    }
}
