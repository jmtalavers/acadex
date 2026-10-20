<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_self_enroll_or_drop_registrar_assigned_classes(): void
    {
        [$student, $offering] = $this->fixture();
        $student->user->assignRole(Role::Student);
        $this->actingAs($student->user);
        $enrollment = Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);

        $this->get('/student/courses')->assertRedirect('/student/subjects');
        $this->post("/student/courses/{$offering->id}/enroll")->assertNotFound();
        $this->delete("/student/enrollments/{$enrollment->id}")->assertNotFound();
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);
    }

    public function test_faculty_forwards_subject_grade_sheet_for_registrar_approval_before_publication(): void
    {
        [$student, $offering] = $this->fixture();
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => Department::query()->firstOrFail()->id, 'employee_number' => 'EMP-1', 'employment_status' => 'active']);
        $offering->update(['faculty_id' => $faculty->id]);
        $enrollment = Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);
        $secondUser = User::factory()->create();
        $second = Student::query()->create(['user_id' => $secondUser->id, 'program_id' => $student->program_id, 'student_number' => 'BULK-'.$secondUser->id, 'year_level' => 1, 'status' => 'active']);
        $secondEnrollment = Enrollment::query()->create(['student_id' => $second->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);
        $gradeSheet = ['grades' => [
            ['enrollment_id' => $enrollment->id, 'final_grade' => '1.75'],
            ['enrollment_id' => $secondEnrollment->id, 'final_grade' => '2.00'],
        ]];
        $this->actingAs($facultyUser)->put("/faculty/classes/{$offering->id}/grades", $gradeSheet)->assertRedirect();
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'final_grade' => '1.75', 'grade_published_at' => null]);
        $this->post("/faculty/classes/{$offering->id}/grades/submit", $gradeSheet)->assertRedirect();
        $this->assertDatabaseHas('course_offerings', ['id' => $offering->id, 'grade_submission_status' => 'submitted']);

        $this->actingAs($student->user)->get('/student/grades')->assertOk()->assertInertia(fn ($page) => $page->where('enrollments.0.grade', null));

        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);
        $this->actingAs($registrar)->get('/registrar/grade-submissions')->assertOk();
        $this->post("/registrar/grade-submissions/{$offering->id}/publish")->assertStatus(409);
        $this->post("/registrar/grade-submissions/{$offering->id}/approve", ['review_note' => 'Checked and complete'])->assertRedirect();
        $this->assertDatabaseHas('course_offerings', ['id' => $offering->id, 'grade_submission_status' => 'approved']);
        $this->actingAs($student->user)->get('/student/grades')->assertOk()->assertInertia(fn ($page) => $page->where('enrollments.0.grade', null));
        $this->actingAs($registrar)->post("/registrar/grade-submissions/{$offering->id}/publish")->assertRedirect();
        $this->actingAs($student->user)->get('/student/grades')->assertInertia(fn ($page) => $page->where('enrollments.0.grade', '1.75'));
    }

    public function test_faculty_grading_module_lists_only_assigned_sections_and_grade_status(): void
    {
        [$student, $offering] = $this->fixture();
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => Department::query()->firstOrFail()->id, 'employee_number' => 'GRADE-'.$facultyUser->id, 'employment_status' => 'active']);
        $offering->update(['faculty_id' => $faculty->id]);
        $enrollment = Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled', 'final_grade' => '1.75']);
        $unassigned = CourseOffering::query()->create(['course_id' => $offering->course_id, 'academic_term_id' => $offering->academic_term_id, 'section' => 'OTHER', 'capacity' => 30, 'enrollment_status' => 'closed']);
        Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $unassigned->id, 'status' => 'enrolled']);

        $this->actingAs($facultyUser)->get('/faculty/grades')->assertOk()->assertInertia(fn ($page) => $page
            ->component('faculty/grades')
            ->has('classes', 1)
            ->where('classes.0.id', $offering->id)
            ->where('classes.0.students.0.id', $enrollment->id)
            ->where('classes.0.students.0.grade', '1.75')
            ->where('classes.0.students.0.published', false)
            ->where('classes.0.grade_status', 'draft'));

        $this->actingAs($student->user)->get('/faculty/grades')->assertForbidden();
    }

    public function test_assigned_faculty_records_attendance_and_student_sees_only_their_own_record(): void
    {
        [$student, $offering] = $this->fixture();
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => Department::query()->firstOrFail()->id, 'employee_number' => 'ATT-'.$facultyUser->id, 'employment_status' => 'active']);
        $offering->update(['faculty_id' => $faculty->id]);
        $enrollment = Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);

        $this->actingAs($facultyUser)->post("/faculty/classes/{$offering->id}/attendance", [
            'attendance_date' => now()->toDateString(),
            'attendance' => [$enrollment->id => 'late'],
        ])->assertRedirect();
        $this->assertDatabaseHas('attendance_records', ['enrollment_id' => $enrollment->id, 'status' => 'late', 'marked_by' => $facultyUser->id]);

        $this->actingAs($student->user)->get("/student/subjects/{$offering->id}")
            ->assertInertia(fn ($page) => $page->where('attendance.total', 1)->where('attendance.late', 1)->where('attendance.records.0.status', 'late'));

        $otherFacultyUser = User::factory()->create();
        $otherFacultyUser->assignRole(Role::Faculty);
        $this->actingAs($otherFacultyUser)->post("/faculty/classes/{$offering->id}/attendance", [
            'attendance_date' => now()->toDateString(), 'attendance' => [$enrollment->id => 'absent'],
        ])->assertNotFound();
    }

    /** @return array{Student, CourseOffering} */
    private function fixture(): array
    {
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'IT', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $department->id, 'code' => 'BSIT', 'name' => 'BSIT', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);
        $student = $this->makeStudent($program->id);
        $term = AcademicTerm::query()->create(['name' => 'First Semester', 'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonths(3)->toDateString(), 'enrollment_opens_on' => now()->subDay()->toDateString(), 'enrollment_closes_on' => now()->addDay()->toDateString(), 'status' => 'active', 'is_current' => true]);
        $course = Course::query()->create(['code' => 'IT101', 'title' => 'Introduction', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'lecture_hours' => 2, 'laboratory_hours' => 3, 'status' => 'active']);
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => $department->id, 'employee_number' => 'F-'.$facultyUser->id, 'employment_status' => 'active']);
        $offering = CourseOffering::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'faculty_id' => $faculty->id, 'section' => 'BSIT-1A', 'capacity' => 1, 'enrollment_status' => 'open', 'meeting_days' => 'MWF', 'starts_at' => '08:00', 'ends_at' => '09:00']);

        return [$student, $offering];
    }

    private function makeStudent(int $programId): Student
    {
        $user = User::factory()->create();

        return Student::query()->create(['user_id' => $user->id, 'program_id' => $programId, 'student_number' => 'S-'.$user->id, 'year_level' => 1, 'status' => 'active']);
    }
}
