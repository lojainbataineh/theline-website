<?php

namespace Tests\Feature\Admin;

use App\Enums\SalesUnitKind;
use App\Filament\Resources\SalesUnits\Pages\ManageSalesUnits;
use App\Models\Order;
use App\Models\SalesUnit;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

class SalesUnitAdminTest extends AdminTestCase
{
    public function test_the_owner_adds_a_street_unit_and_its_link_works(): void
    {
        $this->asOwner();

        Livewire::test(ManageSalesUnits::class)
            ->callAction('create', data: ['kind' => SalesUnitKind::Street->value, 'number' => 1, 'active' => true])
            ->assertHasNoActionErrors();

        $unit = SalesUnit::sole();
        $this->assertSame('STREET 1', $unit->code);
        $this->assertSame('شارع 1 (#1)', $unit->name);
        $this->assertSame(url('/').'/?table=STREET+1&source=qr', $unit->qrUrl());

        auth()->logout();
        $this->get('/menu?table=STREET+1&source=qr')->assertSee($unit->label());
    }

    public function test_changing_the_number_moves_the_code_and_name(): void
    {
        $this->asOwner();
        $unit = SalesUnit::factory()->create(['number' => 23]);

        Livewire::test(ManageSalesUnits::class)
            ->callAction(TestAction::make('edit')->table($unit), data: ['kind' => SalesUnitKind::Table->value, 'number' => 24])
            ->assertHasNoActionErrors();

        $this->assertSame(['TABLE 24', 'طاولة 24 (#24)', 'table24'], [$unit->fresh()->code, $unit->fresh()->name, $unit->fresh()->match_key]);
    }

    public function test_kind_and_number_are_unique(): void
    {
        $this->asOwner();
        SalesUnit::factory()->create(['kind' => SalesUnitKind::Table, 'number' => 5]);

        Livewire::test(ManageSalesUnits::class)
            ->callAction('create', data: ['kind' => SalesUnitKind::Table->value, 'number' => 5])
            ->assertHasActionErrors(['number' => 'unique']);

        Livewire::test(ManageSalesUnits::class)
            ->callAction('create', data: ['kind' => SalesUnitKind::Street->value, 'number' => 5])
            ->assertHasNoActionErrors();
    }

    public function test_each_unit_shows_and_downloads_its_qr(): void
    {
        $this->asOwner();
        $unit = SalesUnit::factory()->create(['number' => 9]);

        Livewire::test(ManageSalesUnits::class)
            ->mountAction(TestAction::make('qr')->table($unit))
            ->assertMountedActionModalSee($unit->qrUrl());

        $this->get(route('ops.qr.download', $unit))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Disposition', 'attachment; filename="theline-qr-table-9.svg"');
    }

    public function test_a_unit_with_orders_is_switched_off_not_deleted(): void
    {
        $owner = $this->asOwner();
        $used = SalesUnit::factory()->create();
        Order::factory()->atTable($used)->create();
        $unused = SalesUnit::factory()->create();

        $this->assertFalse($owner->can('delete', $used));
        $this->assertTrue($owner->can('delete', $unused));
    }
}
