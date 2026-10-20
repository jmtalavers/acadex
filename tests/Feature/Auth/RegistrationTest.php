<?php

namespace Tests\Feature\Auth;

use App\Models\College;
use App\Models\Department;
use App\Models\Program;
use App\Models\SchoolSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
        SchoolSetting::query()->whereKey(1)->update(['registration_enabled' => true]);
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'Information Technology', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $department->id, 'code' => 'BSIT', 'name' => 'BS Information Technology', 'status' => 'active']);
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'requested_program_id' => $program->id,
            'entry_type' => 'first_year',
            'requested_year_level' => 1,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('student_applications', ['user_id' => auth()->id(), 'status' => 'pending']);
        $this->assertDatabaseMissing('students', ['user_id' => auth()->id()]);
        $this->get(route('dashboard'))->assertRedirect(route('student.application-status'));
        $this->get(route('student.application-status'))->assertOk();
    }
}
