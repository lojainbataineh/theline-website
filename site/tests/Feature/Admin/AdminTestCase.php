<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    protected function asOwner(array $attributes = []): User
    {
        $this->actingAs($owner = User::factory()->owner()->create($attributes));

        return $owner;
    }

    protected function asStaff(array $attributes = []): User
    {
        $this->actingAs($staff = User::factory()->staff()->create($attributes));

        return $staff;
    }
}
