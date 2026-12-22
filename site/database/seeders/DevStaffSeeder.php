<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local builds only: a team account for the live orders screen, from DEV_STAFF_EMAIL and DEV_STAFF_PASSWORD in .env.
 * Real accounts are created with `php artisan shop:staff`.
 */
class DevStaffSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('shop.dev_staff.email');
        $password = config('shop.dev_staff.password');

        if (! app()->environment('local') || blank($email) || blank($password)) {
            return;
        }

        User::updateOrCreate(['email' => $email], ['name' => 'The Line owner (dev)', 'password' => $password, 'role' => UserRole::Owner]);
    }
}
