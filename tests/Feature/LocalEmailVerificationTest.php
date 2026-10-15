<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocalEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_accounts_can_access_portal_and_settings_without_changing_verification_status(): void
    {
        $this->app->instance('env', 'local');
        config(['development.skip_email_verification' => true]);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/student')->assertOk();
        $this->get('/settings/appearance')->assertOk();
        $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page->where('mustVerifyEmail', false));
        $this->get('/email/verify')->assertRedirect('/dashboard');
        $this->get('/admin')->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_local_administrators_can_update_access_and_settings(): void
    {
        // Simulated local requests must include a session CSRF token.
        $this->app->instance('env', 'local');
        config(['development.skip_email_verification' => true]);
        $admin = User::factory()->unverified()->create();
        $admin->syncRoles([Role::SuperAdministrator]);
        $target = User::factory()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time(), '_token' => 'local-test-token'])
            ->put('/admin/users/'.$target->id.'/access', [
                '_token' => 'local-test-token', 'roles' => ['faculty'], 'is_active' => true, 'version' => 0, 'reason' => 'Local testing access assignment',
            ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->hasRole(Role::Faculty));
        $this->put('/admin/settings', [
            '_token' => 'local-test-token', 'registration_enabled' => true, 'version' => 0, 'reason' => 'Local registration testing',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('school_settings', ['id' => 1, 'registration_enabled' => true]);
        $this->assertNull($admin->fresh()->email_verified_at);
    }

    public function test_production_ignores_the_local_bypass_flag(): void
    {
        $this->app->instance('env', 'production');
        config(['development.skip_email_verification' => true]);
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/student')->assertRedirect(route('verification.notice'));
        $this->get('/settings/appearance')->assertRedirect(route('verification.notice'));
        $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page->where('mustVerifyEmail', true));
    }

    public function test_local_verification_can_be_reenabled_without_changing_accounts(): void
    {
        $this->app->instance('env', 'local');
        config(['development.skip_email_verification' => false]);
        $this->actingAs(User::factory()->unverified()->create())->get('/student')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verification_notifications_are_suppressed_only_during_local_bypass(): void
    {
        Notification::fake();
        $this->app->instance('env', 'local');
        config(['development.skip_email_verification' => true]);
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();
        Notification::assertNothingSent();
        $this->app->instance('env', 'production');
        $user->sendEmailVerificationNotification();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_local_bypass_does_not_bypass_login_or_inactive_account_checks(): void
    {
        $this->app->instance('env', 'local');
        config(['development.skip_email_verification' => true]);
        $this->get('/student')->assertRedirect('/login');
        $user = User::factory()->unverified()->create();
        $user->is_active = false;
        $user->save();
        $this->actingAs($user)->get('/student')->assertRedirect('/login');
        $this->assertGuest();
    }
}
