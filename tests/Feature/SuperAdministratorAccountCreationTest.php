<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Curriculum;
use App\Models\Department;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SuperAdministratorAccountCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_administrator_can_create_accounts_for_every_role_and_link_academic_profiles(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $admin->assignRole(Role::SuperAdministrator);
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'Information Technology', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $department->id, 'code' => 'BSIT', 'name' => 'Information Technology', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);
        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active']);
        $curriculum = Curriculum::query()->create(['program_id' => $program->id, 'academic_year_id' => $year->id, 'code' => 'BSIT-26', 'name' => 'BSIT 2026', 'version' => 1, 'status' => 'published']);

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertInertia(fn ($page) => $page->component('admin/users')->where('canCreate', true));
        $this->post('/user/confirm-password', ['password' => 'password'])->assertRedirect('/dashboard');

        $this->post('/admin/users', [
            'name' => 'New Student', 'email' => 'new.student@example.test', 'role' => Role::Student->value, 'password' => 'TempStudent#2026',
            'student_number' => '2026-1001', 'program_id' => $program->id, 'curriculum_id' => $curriculum->id, 'year_level' => 1,
        ])->assertRedirect();
        $student = User::query()->where('email', 'new.student@example.test')->firstOrFail();
        $this->assertTrue($student->hasRole(Role::Student));
        $this->assertTrue($student->must_change_password);
        $this->assertDatabaseHas('students', ['user_id' => $student->id, 'student_number' => '2026-1001', 'curriculum_id' => $curriculum->id]);

        $this->post('/admin/users', [
            'name' => 'New Faculty', 'email' => 'new.faculty@example.test', 'role' => Role::Faculty->value, 'password' => 'TempFaculty#2026',
            'department_id' => $department->id, 'employee_number' => 'EMP-1001', 'employment_status' => 'active',
        ])->assertRedirect();
        $facultyUser = User::query()->where('email', 'new.faculty@example.test')->firstOrFail();
        $this->assertTrue($facultyUser->hasRole(Role::Faculty));
        $this->assertDatabaseHas('faculties', ['user_id' => $facultyUser->id, 'employee_number' => 'EMP-1001', 'department_id' => $department->id]);

        $this->post('/admin/users', [
            'name' => 'New Department Head', 'email' => 'new.head@example.test', 'role' => Role::DepartmentHead->value, 'password' => 'TempHead#2026',
            'department_id' => $department->id,
        ])->assertRedirect();
        $head = User::query()->where('email', 'new.head@example.test')->firstOrFail();
        $this->assertTrue($head->hasRole(Role::DepartmentHead));
        $this->assertDatabaseHas('departments', ['id' => $department->id, 'head_user_id' => $head->id]);

        foreach ([Role::SuperAdministrator, Role::SchoolAdministrator, Role::Registrar, Role::AccountingStaff] as $index => $role) {
            $this->post('/admin/users', [
                'name' => 'New '.$role->label(), 'email' => 'new.role'.$index.'@example.test',
                'role' => $role->value, 'password' => 'TempRole#2026',
            ])->assertRedirect();
            $account = User::query()->where('email', 'new.role'.$index.'@example.test')->firstOrFail();
            $this->assertTrue($account->hasRole($role));
        }
    }

    public function test_school_administrator_cannot_use_super_administrator_account_creation(): void
    {
        $schoolAdmin = User::factory()->create();
        $schoolAdmin->assignRole(Role::SchoolAdministrator);

        $this->actingAs($schoolAdmin)->post('/admin/users', [
            'name' => 'Blocked Account', 'email' => 'blocked@example.test', 'role' => Role::Registrar->value, 'password' => 'TempBlocked#2026',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.test']);
    }
}
