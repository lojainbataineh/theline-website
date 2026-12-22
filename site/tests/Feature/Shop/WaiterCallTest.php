<?php

namespace Tests\Feature\Shop;

use App\Enums\SalesUnitKind;
use App\Models\SalesUnit;
use App\Models\WaiterCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaiterCallTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_waiter_call_needs_a_table_session(): void
    {
        $this->postJson('/waiter-calls')->assertForbidden();
        $this->getJson('/waiter-calls/status')->assertJson(['policy_allows_waiter' => false]);
    }

    public function test_a_table_calls_the_waiter_with_a_note(): void
    {
        $unit = SalesUnit::factory()->create(['kind' => SalesUnitKind::Table, 'number' => 7]);
        $this->get('/menu?table=TABLE%207&source=qr')->assertSee(__('shop.waiter_title'));

        $this->postJson('/waiter-calls', ['note' => 'Two more napkins please'])
            ->assertCreated()
            ->assertJson(['cooldown_remaining_seconds' => 300]);

        $this->assertDatabaseHas(WaiterCall::class, ['sales_unit_id' => $unit->id, 'note' => 'Two more napkins please', 'handled_at' => null]);
    }

    public function test_the_same_session_waits_5_minutes_between_calls(): void
    {
        SalesUnit::factory()->create(['number' => 3]);
        $this->get('/menu?table=table-3&source=qr');

        $this->postJson('/waiter-calls')->assertCreated();
        $this->travel(2)->minutes();
        $this->postJson('/waiter-calls')->assertStatus(429)->assertJson(['cooldown_remaining_seconds' => 180]);
        $this->getJson('/waiter-calls/status')->assertJson(['policy_allows_waiter' => true, 'cooldown_remaining_seconds' => 180]);

        $this->travel(3)->minutes();
        $this->get('/menu?table=table-3&source=qr');
        $this->postJson('/waiter-calls')->assertCreated();
        $this->assertSame(2, WaiterCall::count());
    }

    public function test_the_cooldown_holds_across_a_customer_sign_in(): void
    {
        SalesUnit::factory()->create(['number' => 9]);
        $this->get('/menu?table=TABLE%209&source=qr');
        $this->postJson('/waiter-calls')->assertCreated();
        $before = session()->getId();

        $this->travel(1)->minutes();
        session()->regenerate();
        $this->assertNotSame($before, session()->getId());

        $this->postJson('/waiter-calls')->assertStatus(429)->assertJson(['cooldown_remaining_seconds' => 240]);
        $this->getJson('/waiter-calls/status')->assertJson(['cooldown_remaining_seconds' => 240]);
    }

    public function test_street_units_have_no_waiter_button(): void
    {
        SalesUnit::factory()->street()->create(['number' => 1]);
        $this->get('/menu?table=STREET%201&source=qr')->assertDontSee('id="waiterBtn"', false);

        $this->postJson('/waiter-calls')->assertForbidden();
    }

    public function test_a_note_is_at_most_1000_characters(): void
    {
        SalesUnit::factory()->create(['number' => 4]);
        $this->get('/menu?table=TABLE-4&source=qr');

        $this->postJson('/waiter-calls', ['note' => str_repeat('a', 1001)])->assertUnprocessable();
    }
}
