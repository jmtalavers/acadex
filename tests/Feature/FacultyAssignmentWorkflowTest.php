<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FacultyAssignmentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacultyAssignmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_head_proposes_and_school_administrator_approves_before_final_assignment(): void
    {
        [$department, $offering, $departmentHead, $faculty] = $this->fixture();
        $this->actingAs($departmentHead)->get('/department/assignments')->assertOk()->assertInertia(fn ($page) => $page->component('department/assignments')->where('departments.0.code', $department->code)->has('departments.0.offerings', 1));

        $this->post('/department/assignments/'.$offering->id, ['faculty_id' => $faculty->id, 'request_note' => 'Faculty has relevant course experience.'])->assertRedirect();
        $assignment = FacultyAssignmentRequest::query()->firstOrFail();
        $this->assertSame('pending', $assignment->status);
        $this->assertNull($offering->fresh()?->faculty_id);

        $administrator = User::factory()->create();
        $administrator->assignRole(Role::SchoolAdministrator);
        $this->actingAs($administrator)->get('/admin/faculty-assignments')->assertOk()->assertInertia(fn ($page) => $page->component('admin/faculty-assignments')->where('requests.0.proposedFaculty', $faculty->user->name));
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);
        $this->actingAs($registrar)->post('/admin/faculty-assignments/'.$assignment->id.'/approve')->assertForbidden();
        $this->actingAs($administrator)->post('/admin/faculty-assignments/'.$assignment->id.'/approve')->assertRedirect();

        $this->assertDatabaseHas('faculty_assignment_requests', ['id' => $assignment->id, 'status' => 'approved', 'reviewed_by' => $administrator->id]);
        $this->assertDatabaseHas('course_offerings', ['id' => $offering->id, 'faculty_id' => $faculty->id, 'instructor' => $faculty->user->name]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $faculty->user_id]);
    }

    public function test_department_head_cannot_propose_for_another_department_or_choose_inactive_faculty(): void
    {
        [$department, $offering, $departmentHead, $faculty] = $this->fixture();
        $otherDepartment = Department::query()->create(['college_id' => $department->college_id, 'code' => 'OTHER', 'name' => 'Other Department', 'status' => 'active']);
        $otherCourse = Course::query()->create(['department_id' => $otherDepartment->id, 'code' => 'OTH101', 'title' => 'Other subject', 'units' => 3, 'lecture_units' => 3, 'laboratory_units' => 0, 'total_units' => 3, 'status' => 'active']);
        $otherOffering = CourseOffering::query()->create(['course_id' => $otherCourse->id, 'academic_term_id' => $offering->academic_term_id, 'section' => 'OTH-1A', 'capacity' => 30, 'enrollment_status' => 'closed']);
        $this->actingAs($departmentHead)->post('/department/assignments/'.$otherOffering->id, ['faculty_id' => $faculty->id])->assertNotFound();

        $faculty->update(['employment_status' => 'on_leave']);
        $this->post('/department/assignments/'.$offering->id, ['faculty_id' => $faculty->id])->assertSessionHasErrors('faculty_id');
        $this->assertDatabaseCount('faculty_assignment_requests', 0);
    }

    public function test_department_head_without_a_department_link_sees_setup_instructions_instead_of_a_not_found_error(): void
    {
        $departmentHead = User::factory()->create();
        $departmentHead->assignRole(Role::DepartmentHead);

        $this->actingAs($departmentHead)->get('/department/assignments')->assertOk()
            ->assertInertia(fn ($page) => $page->component('department/assignments')->has('departments', 0));
    }

    public function test_one_department_head_can_manage_multiple_departments_and_select_the_target_department(): void
    {
        [$firstDepartment, , $departmentHead] = $this->fixture();
        $secondDepartment = Department::query()->create(['college_id' => $firstDepartment->college_id, 'head_user_id' => $departmentHead->id, 'code' => 'ACCT', 'name' => 'Accounting', 'status' => 'active']);
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => $secondDepartment->id, 'employee_number' => 'ACCT-'.$facultyUser->id, 'employment_status' => 'active']);
        $course = Course::query()->create(['department_id' => $secondDepartment->id, 'code' => 'ACC101', 'title' => 'Accounting', 'units' => 3, 'lecture_units' => 3, 'laboratory_units' => 0, 'total_units' => 3, 'status' => 'active']);
        $offering = CourseOffering::query()->create(['course_id' => $course->id, 'academic_term_id' => AcademicTerm::query()->firstOrFail()->id, 'section' => 'ACC-1A', 'capacity' => 30, 'enrollment_status' => 'closed']);

        $this->actingAs($departmentHead)->get('/department/assignments?department_id='.$secondDepartment->id)->assertOk()
            ->assertInertia(fn ($page) => $page->component('department/assignments')->has('departments', 2)->where('departments.0.code', 'ACCT')->where('departments.0.offerings.0.course', 'ACC101 - Accounting'));
        $this->post('/department/assignments/'.$offering->id, ['department_id' => $secondDepartment->id, 'faculty_id' => $faculty->id])->assertRedirect();
        $this->assertDatabaseHas('faculty_assignment_requests', ['course_offering_id' => $offering->id, 'faculty_id' => $faculty->id]);
    }

    /** @return array{Department, CourseOffering, User, Faculty} */
    private function fixture(): array
    {
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $departmentHead = User::factory()->create();
        $departmentHead->assignRole(Role::DepartmentHead);
        $department = Department::query()->create(['college_id' => $college->id, 'head_user_id' => $departmentHead->id, 'code' => 'IT', 'name' => 'Information Technology', 'status' => 'active']);
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => $department->id, 'employee_number' => 'FAC-'.$facultyUser->id, 'employment_status' => 'active']);
        $term = AcademicTerm::query()->create(['name' => 'First Semester', 'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonths(3)->toDateString(), 'status' => 'active', 'is_current' => true]);
        $course = Course::query()->create(['department_id' => $department->id, 'code' => 'IT101', 'title' => 'Computing', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'status' => 'active']);
        $offering = CourseOffering::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'section' => 'IT-1A', 'capacity' => 30, 'enrollment_status' => 'closed']);

        return [$department, $offering, $departmentHead, $faculty];
    }
}
