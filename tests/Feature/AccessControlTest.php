<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\College;
use App\Models\Department;
use App\Models\Program;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function account(Role $role): User
    {
        $user = User::factory()->create();
        $user->syncRoles([$role]);

        return $user->refresh();
    }

    /** @return array<string, mixed> */
    private function accessPayload(Role $role, bool $active = true, int $version = 0): array
    {
        return ['roles' => [$role->value], 'is_active' => $active, 'version' => $version, 'reason' => 'Approved access assignment'];
    }

    public function test_all_seven_roles_are_routed_to_their_own_portal_and_denied_other_portals(): void
    {
        foreach (Role::cases() as $role) {
            $user = $this->account($role);
            $this->actingAs($user)->get('/dashboard')->assertRedirect($role->home());
            foreach (array_unique(array_map(fn (Role $role) => $role->home(), Role::cases())) as $path) {
                $response = $this->get($path);
                $path === $role->home() ? $response->assertOk() : $response->assertForbidden();
            }
        }
    }

    public function test_registrar_and_school_administrator_can_open_academic_setup_but_accounting_role_cannot(): void
    {
        foreach ([Role::Registrar, Role::SchoolAdministrator] as $role) {
            $this->actingAs($this->account($role))->get('/admin/academic')->assertOk();
        }

        $this->actingAs($this->account(Role::AccountingStaff))->get('/admin/academic')->assertForbidden();
    }

    public function test_multiple_roles_combine_permissions_without_other_portal_access(): void
    {
        $user = $this->account(Role::Faculty);
        $user->assignRole(Role::Student);
        $this->actingAs($user)->get('/faculty')->assertOk();
        $this->get('/student')->assertOk();
        $this->get('/accounting')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_registration_is_closed_by_default_for_get_and_post(): void
    {
        $this->get('/register')->assertForbidden();
        $this->post('/register', ['name' => 'Unapproved User', 'email' => 'unapproved@example.test', 'password' => 'password', 'password_confirmation' => 'password'])->assertForbidden();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_public_registration_cannot_assign_roles_or_activation_fields(): void
    {
        SchoolSetting::query()->whereKey(1)->update(['registration_enabled' => true]);
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'IT', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $department->id, 'code' => 'BSIT', 'name' => 'BSIT', 'status' => 'active']);
        $this->post('/register', [
            'name' => 'Student', 'email' => 'student@example.test', 'password' => 'password', 'password_confirmation' => 'password',
            'requested_program_id' => $program->id, 'entry_type' => 'first_year', 'requested_year_level' => 1,
            'roles' => ['super_administrator'], 'is_active' => false, 'email_verified_at' => now(),
        ])->assertRedirect('/dashboard');
        $user = User::query()->sole();
        $this->assertSame(['student'], $user->roleNames());
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
    }

    public function test_inactive_accounts_cannot_log_in_or_reuse_authenticated_sessions(): void
    {
        $user = $this->account(Role::Student);
        $user->is_active = false;
        $user->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/student')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_students_cannot_change_access_or_school_settings(): void
    {
        $student = $this->account(Role::Student);
        $target = $this->account(Role::Faculty);
        $this->actingAs($student)->withSession(['auth.password_confirmed_at' => time()])
            ->put('/admin/users/'.$target->id.'/access', $this->accessPayload(Role::SuperAdministrator))->assertForbidden();
        $this->put('/admin/settings', ['registration_enabled' => true, 'version' => 0, 'reason' => 'Unauthorized registration policy'])->assertForbidden();
        $this->assertSame(['faculty'], $target->fresh()->roleNames());
        $this->assertFalse(SchoolSetting::registrationEnabled());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_school_administrators_cannot_promote_or_modify_administrators_or_themselves(): void
    {
        $actor = $this->account(Role::SchoolAdministrator);
        $target = $this->account(Role::Student);
        $protected = $this->account(Role::SuperAdministrator);
        $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()]);
        $this->put('/admin/users/'.$target->id.'/access', $this->accessPayload(Role::SuperAdministrator))->assertSessionHasErrors('roles');
        $this->put('/admin/users/'.$protected->id.'/access', $this->accessPayload(Role::Student))->assertForbidden();
        $this->put('/admin/users/'.$actor->id.'/access', $this->accessPayload(Role::SuperAdministrator))->assertForbidden();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_administrators_can_change_ordinary_access_and_changes_are_audited(): void
    {
        $actor = $this->account(Role::SchoolAdministrator);
        $target = $this->account(Role::Student);
        DB::table('sessions')->insert(['id' => 'target-session', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()])
            ->put('/admin/users/'.$target->id.'/access', $this->accessPayload(Role::Faculty, false))->assertSessionHasNoErrors();
        $this->assertSame(['faculty'], $target->fresh()->roleNames());
        $this->assertFalse($target->fresh()->is_active);
        $this->assertSame(1, $target->fresh()->access_version);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
        $audit = AuditLog::query()->sole();
        $this->assertSame($actor->id, $audit->actor_user_id);
        $this->assertSame('user.access.updated', $audit->event);
        $this->assertSame(['roles' => ['student'], 'is_active' => true], $audit->metadata['before']);
    }

    public function test_stale_access_updates_are_rejected(): void
    {
        $actor = $this->account(Role::SuperAdministrator);
        $target = $this->account(Role::Student);
        $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()]);
        $url = '/admin/users/'.$target->id.'/access';
        $this->put($url, $this->accessPayload(Role::Faculty))->assertSessionHasNoErrors();
        $this->put($url, $this->accessPayload(Role::Registrar))->assertSessionHasErrors('version');
        $this->assertSame(['faculty'], $target->fresh()->roleNames());
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_access_changes_require_recent_password_confirmation(): void
    {
        $actor = $this->account(Role::SuperAdministrator);
        $target = $this->account(Role::Student);
        $this->actingAs($actor)->from('/admin/users')->put('/admin/users/'.$target->id.'/access', $this->accessPayload(Role::Faculty))->assertRedirect(route('password.confirm'));
        $this->assertSame(['student'], $target->fresh()->roleNames());
        $this->post('/user/confirm-password', ['password' => 'password'])->assertRedirect('/admin/users');
        $this->put('/admin/users/'.$target->id.'/access', $this->accessPayload(Role::Faculty))->assertSessionHasNoErrors();
        $this->assertSame(['faculty'], $target->fresh()->roleNames());
    }

    public function test_super_administrators_cannot_deactivate_or_demote_themselves(): void
    {
        $actor = $this->account(Role::SuperAdministrator);
        $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()])
            ->put('/admin/users/'.$actor->id.'/access', $this->accessPayload(Role::Student, false))->assertForbidden();
        $this->assertTrue($actor->fresh()->is_active);
        $this->assertTrue($actor->fresh()->hasRole(Role::SuperAdministrator));
    }

    public function test_registration_setting_changes_are_versioned_and_audited(): void
    {
        $actor = $this->account(Role::SchoolAdministrator);
        $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()])
            ->put('/admin/settings', ['registration_enabled' => true, 'version' => 0, 'reason' => 'Admissions registration period'])->assertSessionHasNoErrors();
        $this->assertTrue(SchoolSetting::registrationEnabled());
        $this->assertDatabaseHas('audit_logs', ['event' => 'school.registration.updated', 'actor_user_id' => $actor->id]);
        $this->put('/admin/settings', ['registration_enabled' => false, 'version' => 0, 'reason' => 'Stale registration change'])->assertSessionHasErrors('version');
        $this->assertTrue(SchoolSetting::registrationEnabled());
    }

    public function test_admin_views_paginate_filter_and_do_not_expose_credentials(): void
    {
        $actor = $this->account(Role::SuperAdministrator);
        $this->account(Role::Faculty);
        $this->actingAs($actor)->get('/admin/users?role=faculty')
            ->assertInertia(fn (Assert $page) => $page->component('admin/users')
                ->has('users.data', 1)->where('users.data.0.roles', ['faculty'])
                ->missing('users.data.0.password')->missing('auth.user.two_factor_secret'));
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/audit')->assertOk();
    }

    public function test_staff_cannot_self_delete_to_bypass_account_retention(): void
    {
        $actor = $this->account(Role::Faculty);
        $this->actingAs($actor)->delete('/settings/profile', ['password' => 'password'])->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $actor->id]);
    }

    public function test_privileged_login_requires_a_valid_mfa_code_when_enrolled(): void
    {
        $engine = new Google2FA;
        $secret = $engine->generateSecretKey();
        $user = $this->account(Role::SuperAdministrator);
        $user->two_factor_secret = encrypt($secret);
        $user->two_factor_recovery_codes = encrypt(json_encode(['test-recovery-code']));
        $user->two_factor_confirmed_at = now();
        $user->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['code' => 'invalid'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['code' => $engine->getCurrentOtp($secret)])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivation_during_pending_mfa_prevents_completed_login(): void
    {
        $engine = new Google2FA;
        $secret = $engine->generateSecretKey();
        $user = $this->account(Role::Faculty);
        $user->two_factor_secret = encrypt($secret);
        $user->two_factor_recovery_codes = encrypt(json_encode(['test-recovery-code']));
        $user->two_factor_confirmed_at = now();
        $user->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $user->is_active = false;
        $user->save();
        $this->post('/two-factor-challenge', ['code' => $engine->getCurrentOtp($secret)])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_bootstrap_command_creates_only_the_first_administrator_without_verifying_email(): void
    {
        $this->artisan('campusone:bootstrap-admin', ['email' => 'admin@example.test'])
            ->expectsQuestion('Full name', 'Initial Administrator')
            ->expectsQuestion('Password (at least 12 characters, mixed case, number, symbol)', 'Strong-Password-123!')
            ->expectsQuestion('Confirm password', 'Strong-Password-123!')
            ->assertSuccessful();
        $user = User::query()->sole();
        $this->assertTrue($user->hasRole(Role::SuperAdministrator));
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->artisan('campusone:bootstrap-admin', ['email' => 'second@example.test'])->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }
}
