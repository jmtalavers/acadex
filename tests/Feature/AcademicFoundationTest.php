<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AcademicFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function academicUser(Role $role = Role::SuperAdministrator): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_authorized_administrators_can_manage_academic_records(): void
    {
        $this->actingAs($this->academicUser(Role::Registrar));

        $this->get('/admin/academic')->assertOk()->assertInertia(fn ($page) => $page->component('admin/academic-index'));
        $this->post('/admin/academic/colleges', [
            'code' => 'CCIS', 'name' => 'College of Computing', 'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('colleges', ['code' => 'CCIS', 'name' => 'College of Computing']);
    }

    public function test_administrators_and_registrar_can_open_course_offerings(): void
    {
        foreach ([Role::SuperAdministrator, Role::SchoolAdministrator, Role::Registrar] as $role) {
            $user = $this->academicUser($role);
            $this->assertTrue($user->can('academic.manage'));
            $this->actingAs($user)
                ->get('/admin/academic/course-offerings')
                ->assertOk()
                ->assertInertia(fn ($page) => $page->component('admin/academic-resource')->where('resource', 'course-offerings'));
        }
    }

    public function test_registrar_can_create_sections_and_select_them_for_subject_offerings(): void
    {
        $this->actingAs($this->academicUser(Role::Registrar));
        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active']);
        $term = AcademicTerm::query()->create(['academic_year_id' => $year->id, 'name' => 'First Semester', 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-20', 'status' => 'active']);
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'Information Technology', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $department->id, 'code' => 'BSIT', 'name' => 'BS Information Technology', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);
        $course = Course::query()->create(['department_id' => $department->id, 'code' => 'IT101', 'title' => 'Introduction to Computing', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'status' => 'active']);
        $curriculum = Curriculum::query()->create(['program_id' => $program->id, 'academic_year_id' => $year->id, 'code' => 'BSIT-2026', 'name' => 'BSIT Curriculum', 'version' => 1, 'status' => 'published']);
        CurriculumCourse::query()->create(['curriculum_id' => $curriculum->id, 'course_id' => $course->id, 'recommended_year_level' => 1, 'recommended_semester' => 'First Semester', 'classification' => 'required']);

        $this->post('/admin/academic/sections', ['program_id' => $program->id, 'year_level' => 1, 'name' => 'BSIT-1A'])->assertRedirect();
        $this->get('/admin/academic/course-offerings')->assertInertia(fn ($page) => $page
            ->where('fields.2.type', 'section')
            ->where('fields.2.options.0.value', 'BSIT-1A'));

        $payload = ['course_id' => $course->id, 'academic_term_id' => $term->id, 'section' => 'BSIT-1A', 'capacity' => 40, 'enrollment_status' => 'closed', 'meeting_days' => 'MWF', 'starts_at' => '08:30', 'ends_at' => '09:30'];
        $this->post('/admin/academic/course-offerings', [...$payload, 'section' => 'UNLISTED'])->assertSessionHasErrors('section');
        $otherProgram = Program::query()->create(['department_id' => $department->id, 'code' => 'BSBA', 'name' => 'BS Business Administration', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);
        $this->post('/admin/academic/sections', ['program_id' => $otherProgram->id, 'year_level' => 1, 'name' => 'BSBA-1A'])->assertRedirect();
        $this->post('/admin/academic/course-offerings', [...$payload, 'section' => 'BSBA-1A'])->assertSessionHasErrors('section');
        $this->post('/admin/academic/course-offerings', $payload)->assertRedirect();
        $this->assertDatabaseHas('course_offerings', ['course_id' => $course->id, 'section' => 'BSIT-1A']);
        $offeringId = (int) CourseOffering::query()->where('course_id', $course->id)->value('id');
        $this->get('/admin/academic/course-offerings')->assertInertia(fn ($page) => $page
            ->where('records.data.0.values.starts_at', '08:30')
            ->where('records.data.0.values.ends_at', '09:30'));
        $this->put('/admin/academic/course-offerings/'.$offeringId, $payload)->assertRedirect();
        $sectionId = (int) Section::query()->where('name', 'BSIT-1A')->value('id');
        $this->put('/admin/academic/sections/'.$sectionId, ['program_id' => $program->id, 'year_level' => 1, 'name' => 'BSIT-1B'])->assertRedirect();
        $this->assertDatabaseHas('course_offerings', ['course_id' => $course->id, 'section' => 'BSIT-1B']);
        $this->delete('/admin/academic/sections/'.$sectionId)->assertSessionHasErrors('record');
    }

    public function test_students_cannot_open_academic_administration(): void
    {
        $this->actingAs($this->academicUser(Role::Student))
            ->get('/admin/academic')
            ->assertForbidden();
    }

    public function test_academic_terms_require_valid_dates_and_a_single_current_term(): void
    {
        $this->actingAs($this->academicUser());
        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active']);
        $invalid = $this->post('/admin/academic/academic-terms', [
            'academic_year_id' => $year->id, 'name' => 'First Semester', 'starts_on' => '2026-12-01', 'ends_on' => '2026-08-01',
            'status' => 'active', 'is_current' => '1',
        ]);
        $invalid->assertSessionHasErrors('ends_on');

        $this->post('/admin/academic/academic-terms', [
            'academic_year_id' => $year->id, 'name' => 'First Semester', 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-20',
            'enrollment_opens_on' => '2026-07-01', 'enrollment_closes_on' => '2026-08-15', 'status' => 'active', 'is_current' => '1',
        ])->assertRedirect();
        $this->post('/admin/academic/academic-terms', [
            'academic_year_id' => $year->id, 'name' => 'Second Semester', 'starts_on' => '2027-01-05', 'ends_on' => '2027-05-20',
            'status' => 'active', 'is_current' => '1',
        ])->assertRedirect();

        $this->assertSame(1, AcademicTerm::query()->where('is_current', true)->count());
        $this->assertSame('Second Semester', AcademicTerm::query()->where('is_current', true)->value('name'));
    }

    public function test_code_uniqueness_and_program_department_relationship_are_enforced(): void
    {
        $this->actingAs($this->academicUser());
        $college = College::query()->create(['code' => 'CBA', 'name' => 'Business', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'MGT', 'name' => 'Management', 'status' => 'active']);
        $this->post('/admin/academic/programs', [
            'department_id' => $department->id, 'code' => 'BSBA', 'name' => 'BS Business Administration', 'degree_type' => 'Bachelor of Science',
            'standard_duration_years' => '4', 'status' => 'active',
        ])->assertRedirect();

        $this->post('/admin/academic/programs', [
            'department_id' => $department->id, 'code' => 'BSBA', 'name' => 'Duplicate', 'degree_type' => 'Bachelor of Science',
            'standard_duration_years' => '4', 'status' => 'active',
        ])->assertSessionHasErrors('code');
        $this->assertSame($department->id, Program::query()->where('code', 'BSBA')->value('department_id'));
    }

    public function test_course_units_are_calculated_and_circular_prerequisites_are_rejected(): void
    {
        $this->actingAs($this->academicUser());
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'Information Technology', 'status' => 'active']);
        $this->post('/admin/academic/courses', [
            'department_id' => $department->id, 'code' => 'IT101', 'title' => 'Computing', 'lecture_units' => '2', 'laboratory_units' => '1',
            'lecture_hours' => '2', 'laboratory_hours' => '3', 'status' => 'active',
        ])->assertRedirect();
        $first = Course::query()->where('code', 'IT101')->firstOrFail();
        $second = Course::query()->create(['code' => 'IT102', 'title' => 'Programming', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'status' => 'active']);
        $third = Course::query()->create(['code' => 'IT201', 'title' => 'Data Structures', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'status' => 'active']);

        $this->assertSame('3.0', $first->fresh()->total_units);
        $this->post('/admin/academic/course-prerequisites', ['course_id' => $second->id, 'prerequisite_course_id' => $first->id, 'type' => 'prerequisite'])->assertRedirect();
        $this->post('/admin/academic/course-prerequisites', ['course_id' => $third->id, 'prerequisite_course_id' => $second->id, 'type' => 'prerequisite'])->assertRedirect();
        $this->post('/admin/academic/course-prerequisites', ['course_id' => $first->id, 'prerequisite_course_id' => $third->id, 'type' => 'prerequisite'])->assertSessionHasErrors('prerequisite_course_id');
    }

    public function test_referenced_colleges_cannot_be_deleted_and_curriculum_versions_are_unique(): void
    {
        $this->actingAs($this->academicUser());
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'Information Technology', 'status' => 'active']);
        $this->delete('/admin/academic/colleges/'.$college->id)->assertSessionHasErrors('record');

        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $college->departments()->first()->id, 'code' => 'BSIT', 'name' => 'BSIT', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);
        $payload = ['program_id' => $program->id, 'academic_year_id' => $year->id, 'code' => 'BSIT-2026-V1', 'name' => 'BSIT Curriculum', 'version' => '1', 'status' => 'draft'];
        $this->post('/admin/academic/curricula', $payload)->assertRedirect();
        $this->post('/admin/academic/curricula', [...$payload, 'code' => 'BSIT-2026-V1B'])->assertSessionHasErrors('version');
    }

    public function test_course_used_by_a_section_cannot_be_deleted(): void
    {
        $this->actingAs($this->academicUser(Role::Registrar));
        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active']);
        $term = AcademicTerm::query()->create(['academic_year_id' => $year->id, 'name' => 'First Semester', 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-20', 'status' => 'active']);
        $course = Course::query()->create(['code' => 'IT101', 'title' => 'Computing', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'status' => 'active']);
        CourseOffering::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'section' => 'IT-1A', 'capacity' => 30, 'enrollment_status' => 'closed']);

        $this->delete('/admin/academic/courses/'.$course->id)->assertSessionHasErrors('record');
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
    }

    public function test_student_and_faculty_records_link_existing_accounts_without_copying_credentials(): void
    {
        $this->actingAs($this->academicUser(Role::Registrar));
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'Information Technology', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $department->id, 'code' => 'BSIT', 'name' => 'BSIT', 'degree_type' => 'Bachelor of Science', 'standard_duration_years' => 4, 'status' => 'active']);
        $studentAccount = User::factory()->create();
        $facultyAccount = User::factory()->create();

        $this->post('/admin/academic/students', [
            'user_id' => $studentAccount->id, 'program_id' => $program->id, 'student_number' => '2026-01001',
            'admission_date' => '2026-06-01', 'year_level' => '1', 'status' => 'active',
        ])->assertRedirect();
        $this->post('/admin/academic/faculty', [
            'user_id' => $facultyAccount->id, 'department_id' => $department->id,
            'employee_number' => 'EMP-01001', 'employment_status' => 'active',
        ])->assertRedirect();

        $this->assertSame($studentAccount->id, Student::query()->where('student_number', '2026-01001')->value('user_id'));
        $this->assertSame($facultyAccount->id, Faculty::query()->where('employee_number', 'EMP-01001')->value('user_id'));
        $this->assertTrue($studentAccount->fresh()->hasRole(Role::Student));
        $this->assertTrue($facultyAccount->fresh()->hasRole(Role::Faculty));
        $this->assertFalse(Schema::hasColumn('students', 'password'));
        $this->assertFalse(Schema::hasColumn('faculties', 'password'));
    }
}
