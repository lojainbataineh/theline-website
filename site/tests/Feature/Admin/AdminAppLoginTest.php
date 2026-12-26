<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\AdminAppSession;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use ReflectionMethod;

/**
 * The web admin inside the dashboard app: Filament's login page every time, no "remember me" or autofill, 15
 * minutes without use ends the session, wrong attempts are limited (docs/API.md, "Admin panel (owner)").
 */
class AdminAppLoginTest extends AdminTestCase
{
    private const APP_AGENT = 'Mozilla/5.0 (Linux; Android 16) Chrome/140 Mobile Safari/537.36 TheLineDashboard';

    public function test_the_single_use_login_link_is_gone(): void
    {
        $owner = User::factory()->owner()->create();

        $this->post('/admin/app-login', ['token' => str_repeat('a', 64)])->assertNotFound();
        $this->actingAs($owner, 'sanctum')->postJson('/api/v1/admin/login-link')->assertNotFound();
        $this->assertFalse(Schema::hasTable('admin_login_links'));
    }

    public function test_the_app_gets_the_login_page_without_remember_me_or_autofill(): void
    {
        $this->withHeader('User-Agent', self::APP_AGENT)->get('/admin/login')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('autocomplete="off"', false)
            ->assertDontSee('data.remember', false);

        Livewire::withHeaders(['User-Agent' => self::APP_AGENT])->test(Login::class)
            ->assertSet('inApp', true)
            ->assertFormFieldExists('password')
            ->assertFormFieldDoesNotExist('remember');
    }

    public function test_a_computer_browser_keeps_remember_me(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('data.remember', false);

        $owner = User::factory()->owner()->create(['email' => 'owner@theline.test', 'remember_token' => null]);

        Livewire::test(Login::class)
            ->assertSet('inApp', false)
            ->fillForm(['email' => 'owner@theline.test', 'password' => 'password', 'remember' => true])
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull($owner->fresh()->getRememberToken());
    }

    public function test_the_app_signs_in_with_email_and_password_and_is_never_remembered(): void
    {
        $owner = User::factory()->owner()->create(['email' => 'owner@theline.test', 'remember_token' => null]);

        Livewire::withHeaders(['User-Agent' => self::APP_AGENT])->test(Login::class)
            ->fillForm(['email' => 'owner@theline.test', 'password' => 'password'])
            ->set('data.remember', true)
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($owner);
        $this->assertEmpty($owner->fresh()->getRememberToken());
    }

    public function test_the_in_app_flag_cannot_be_switched_off_from_the_page(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::withHeaders(['User-Agent' => self::APP_AGENT])->test(Login::class)->set('inApp', false);
    }

    public function test_a_wrong_password_and_an_unknown_email_get_the_same_message(): void
    {
        User::factory()->owner()->create(['email' => 'owner@theline.test']);
        $message = __('filament-panels::auth/pages/login.messages.failed');

        foreach (['owner@theline.test', 'nobody@theline.test'] as $email) {
            Livewire::test(Login::class)
                ->fillForm(['email' => $email, 'password' => 'wrong-password'])
                ->call('authenticate')
                ->assertHasErrors(['data.email' => $message]);
        }

        $this->assertGuest();
        $this->assertSame('البريد الإلكتروني أو كلمة المرور مش صحيحين.', $message);
    }

    public function test_wrong_attempts_are_limited_with_an_arabic_message(): void
    {
        User::factory()->owner()->create(['email' => 'owner@theline.test']);

        foreach (range(1, Login::MAX_WRONG) as $attempt) {
            Livewire::test(Login::class)
                ->fillForm(['email' => 'owner@theline.test', 'password' => 'wrong-'.$attempt])
                ->call('authenticate')
                ->assertHasErrors('data.email');
            $this->travel(61)->seconds(); // past Filament's own 5-a-minute limit: this is the per-email one
        }

        // Even the right password waits now, and the message says how long, in Arabic.
        Livewire::test(Login::class)
            ->fillForm(['email' => 'owner@theline.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertNotified('محاولات دخول كثير');

        $this->assertGuest();

        // Another account still signs in.
        User::factory()->owner()->create(['email' => 'other@theline.test']);
        Livewire::test(Login::class)
            ->fillForm(['email' => 'other@theline.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_fifteen_minutes_without_use_in_the_app_ends_the_session(): void
    {
        $this->asOwner();

        $this->withHeader('User-Agent', self::APP_AGENT)
            ->withSession([AdminAppSession::ACTIVE_AT => now()->subMinutes(16)->getTimestamp()])
            ->get('/admin')
            ->assertRedirect('/admin/login')
            ->assertSessionHas(AdminAppSession::EXPIRED, true);

        $this->assertGuest();

        // The login page that follows says why.
        session()->flash(AdminAppSession::EXPIRED, true);
        Livewire::withHeaders(['User-Agent' => self::APP_AGENT])->test(Login::class)
            ->assertNotified(__('admin.login.idle_title'));
    }

    public function test_use_within_fifteen_minutes_keeps_the_session(): void
    {
        $this->asOwner();

        $this->withHeader('User-Agent', self::APP_AGENT)
            ->withSession([AdminAppSession::ACTIVE_AT => now()->subMinutes(14)->getTimestamp()])
            ->get('/admin')
            ->assertOk()
            ->assertSessionHas(AdminAppSession::ACTIVE_AT, now()->getTimestamp());

        $this->assertAuthenticated();
    }

    public function test_a_computer_browser_has_no_idle_limit(): void
    {
        $this->asOwner();

        $this->withSession([AdminAppSession::ACTIVE_AT => now()->subHours(3)->getTimestamp()])
            ->get('/admin')
            ->assertOk();

        $this->assertAuthenticated();
    }

    public function test_a_page_refreshing_itself_is_not_use(): void
    {
        $isUse = new ReflectionMethod(AdminAppSession::class, 'isUse');
        $livewire = fn (array $component): Request => tap(
            Request::create('/livewire/update', 'POST', ['components' => [$component]]),
            fn (Request $request) => $request->headers->set('X-Livewire', '1'),
        );

        $poll = ['updates' => [], 'calls' => [['method' => '$refresh', 'params' => [], 'metadata' => ['type' => 'poll']]]];
        $click = ['updates' => [], 'calls' => [['method' => 'save', 'params' => [], 'metadata' => []]]];
        $typing = ['updates' => ['data.name' => 'x'], 'calls' => []];

        $this->assertFalse($isUse->invoke(null, $livewire($poll)));
        $this->assertTrue($isUse->invoke(null, $livewire($click)));
        $this->assertTrue($isUse->invoke(null, $livewire($typing)));
        $this->assertTrue($isUse->invoke(null, Request::create('/admin/orders')));
    }

    public function test_signing_out_of_the_panel_keeps_the_app_signed_in(): void
    {
        $owner = $this->asOwner();
        $owner->createToken('dashboard-app');
        DeviceToken::factory()->for($owner)->create();

        $this->withHeader('User-Agent', self::APP_AGENT)->post('/admin/logout')->assertRedirect();

        $this->assertGuest();
        $this->assertSame(1, $owner->tokens()->count());
        $this->assertSame(1, $owner->deviceTokens()->count());
    }
}
