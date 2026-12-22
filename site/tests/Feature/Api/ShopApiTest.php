<?php

namespace Tests\Feature\Api;

use App\Models\DeviceToken;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopApiTest extends TestCase
{
    use RefreshDatabase;

    private User $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = User::factory()->staff()->create();
        Sanctum::actingAs($this->team, ['ops']);
        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_the_receiving_switch_closes_and_opens_the_site(): void
    {
        $this->getJson('/api/v1/settings/receiving')->assertOk()->assertJson(['receiving' => true]);

        $this->putJson('/api/v1/settings/receiving', ['receiving' => false])->assertOk()->assertJson(['receiving' => false]);
        $this->assertFalse(ShopSettings::receivingOrders());
        $this->get('/menu')->assertSee('class="closed-bar"', false);

        $this->putJson('/api/v1/settings/receiving', ['receiving' => true])->assertJson(['receiving' => true]);
        $this->putJson('/api/v1/settings/receiving', ['receiving' => 'maybe'])->assertUnprocessable();
    }

    public function test_waiter_calls_list_and_done(): void
    {
        $call = WaiterCall::factory()->create(['note' => 'Water please']);
        WaiterCall::factory()->create(['handled_at' => now()]);

        $this->getJson('/api/v1/waiter-calls')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.note', 'Water please');

        $this->postJson("/api/v1/waiter-calls/{$call->id}/handle")->assertNoContent();

        $this->assertSame($this->team->id, $call->fresh()->handled_by);
        $this->getJson('/api/v1/waiter-calls')->assertJsonCount(0, 'data');
    }

    public function test_the_device_push_token_is_saved_once_and_moves_with_the_account(): void
    {
        $token = str_repeat('fcm-token_', 16);

        $this->postJson('/api/v1/devices', ['token' => $token, 'platform' => 'android', 'device_name' => 'Kitchen', 'app_version' => '1.0.0'])->assertCreated();
        $this->postJson('/api/v1/devices', ['token' => $token, 'platform' => 'android'])->assertOk();
        $this->assertSame(1, DeviceToken::count());

        $other = User::factory()->owner()->create();
        Sanctum::actingAs($other, ['ops']);
        $this->postJson('/api/v1/devices', ['token' => $token, 'platform' => 'android'])->assertOk();

        $this->assertSame($other->id, DeviceToken::first()->user_id);
    }

    public function test_the_device_token_is_removed_on_sign_out(): void
    {
        $device = DeviceToken::factory()->for($this->team)->create();

        $this->deleteJson('/api/v1/devices', ['token' => $device->token])->assertNoContent();

        $this->assertModelMissing($device);
    }

    public function test_device_fields_are_checked(): void
    {
        $this->postJson('/api/v1/devices', ['token' => 'x', 'platform' => 'windows'])->assertUnprocessable()->assertJsonValidationErrors('platform');
        $this->postJson('/api/v1/devices', ['platform' => 'android'])->assertUnprocessable()->assertJsonValidationErrors('token');
    }
}
