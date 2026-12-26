<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\AdminLoginLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * "لوحة الإدارة" in the dashboard app: the owner gets a single-use, 60-second link that opens the web admin in a
 * normal web session. Staff never get one, and a link works once.
 */
class AdminLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_gets_in_with_a_single_use_link(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner, ['ops']);

        $answer = $this->postJson('/api/v1/admin/login-link')
            ->assertCreated()
            ->assertJsonPath('url', route('admin.app-login'))
            ->assertJsonPath('expires_in', 60)
            ->json();

        $this->assertSame(64, strlen($answer['token']));
        $this->assertStringNotContainsString($answer['token'], $answer['url']);
        $link = AdminLoginLink::sole();
        $this->assertSame(hash('sha256', $answer['token']), $link->token_hash);
        $this->assertDatabaseMissing('admin_login_links', ['token_hash' => $answer['token']]);

        $this->app['auth']->forgetGuards();
        $this->post('/admin/app-login', ['token' => $answer['token']])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($owner, 'web');
        $this->get('/admin')->assertOk();
        $this->assertNotNull($link->fresh()->used_at);
    }

    public function test_staff_get_403_even_when_calling_the_endpoint_directly(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->postJson('/api/v1/admin/login-link')->assertForbidden()->assertJsonMissingPath('token');
        $this->assertSame(0, AdminLoginLink::count());
    }

    public function test_guests_and_customers_get_no_link(): void
    {
        $this->postJson('/api/v1/admin/login-link')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['ops']);
        $this->postJson('/api/v1/admin/login-link')->assertForbidden();
        $this->assertSame(0, AdminLoginLink::count());
    }

    public function test_a_used_link_fails(): void
    {
        $secret = AdminLoginLink::issue(User::factory()->owner()->create());

        $this->post('/admin/app-login', ['token' => $secret])->assertRedirect('/admin');
        $this->post('/admin/app-login', ['token' => $secret])->assertRedirect('/admin/login');

        $this->assertGuest('web');
    }

    public function test_an_expired_link_fails(): void
    {
        $secret = AdminLoginLink::issue(User::factory()->owner()->create());

        $this->travel(61)->seconds();

        $this->post('/admin/app-login', ['token' => $secret])->assertRedirect('/admin/login');
        $this->assertGuest('web');
    }

    public function test_unknown_or_missing_secrets_fail(): void
    {
        AdminLoginLink::issue(User::factory()->owner()->create());

        $this->post('/admin/app-login', ['token' => str_repeat('a', 64)])->assertRedirect('/admin/login');
        $this->post('/admin/app-login')->assertRedirect('/admin/login');
        $this->get('/admin/app-login')->assertMethodNotAllowed();

        $this->assertGuest('web');
    }

    public function test_a_link_stops_working_when_its_owner_is_no_longer_the_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $secret = AdminLoginLink::issue($owner);

        $owner->update(['role' => UserRole::Staff]);

        $this->post('/admin/app-login', ['token' => $secret])->assertRedirect('/admin/login');
        $this->assertGuest('web');
    }

    public function test_links_are_rate_limited(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);

        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/admin/login-link')->assertCreated();
        }

        $this->postJson('/api/v1/admin/login-link')->assertTooManyRequests();
    }
}
