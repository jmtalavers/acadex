<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_can_download_the_student_template_and_export(): void
    {
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);

        $template = $this->actingAs($registrar)->get('/admin/academic/students/template')
            ->assertOk()
            ->assertDownload('campusone-student-import-template.xlsx');
        $path = tempnam(sys_get_temp_dir(), 'campusone-template-');
        file_put_contents($path, $template->streamedContent());
        $downloaded = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx)->load($path);
        unlink($path);
        $studentsSheet = $downloaded->getSheetByName('Students');
        $this->assertNotNull($studentsSheet);
        $this->assertSame('CAMPUSONE  |  STUDENT MIGRATION', $studentsSheet->getCell('A1')->getValue());
        $this->assertSame(StudentSpreadsheet::TEMPLATE_HEADERS, array_values($studentsSheet->rangeToArray('A4:I4')[0]));
        $this->assertSame(DataValidation::TYPE_LIST, $studentsSheet->getCell('G5')->getDataValidation()->getType());
        $this->assertSame(DataValidation::TYPE_LIST, $studentsSheet->getCell('H5')->getDataValidation()->getType());
        $this->get('/admin/academic/students/export')
            ->assertOk()
            ->assertDownload('campusone-students.xlsx');
    }

    public function test_registrar_can_import_students_and_accounts_are_forced_to_change_temporary_password(): void
    {
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);
        $setup = $this->sectionSetup();
        $program = $setup['program'];

        $response = $this->actingAs($registrar)->post('/admin/academic/students/import', [
            'file' => $this->workbook([['Ana Student', 'ana@example.test', '2026-0001', 'BSIT', 'BSIT-26', '2026-06-01', '1', 'active', 'BSIT-1A']], true),
            'default_password' => 'Temporary#2026',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'ana@example.test', 'must_change_password' => true, 'email_verified_at' => null]);
        $this->assertDatabaseHas('students', ['student_number' => '2026-0001', 'program_id' => $program->id]);
        $student = Student::query()->where('student_number', '2026-0001')->firstOrFail();
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'course_offering_id' => $setup['offering']->id, 'status' => 'enrolled']);
        $this->assertTrue($student->user->hasRole(Role::Student));
        $this->assertTrue(Hash::check('Temporary#2026', $student->user->password));

        $this->actingAs($student->user)->get('/dashboard')->assertRedirect('/password/change');
        $this->put('/password/change', [
            'current_password' => 'Temporary#2026',
            'password' => 'NewStudent#2026',
            'password_confirmation' => 'NewStudent#2026',
        ])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', ['id' => $student->user_id, 'must_change_password' => false]);
        $this->assertTrue(Hash::check('NewStudent#2026', $student->user->fresh()->password));
    }

    public function test_import_rejects_a_bad_row_without_creating_any_students(): void
    {
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);
        Program::query()->create(['code' => 'BSIT', 'name' => 'Information Technology', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);

        $this->actingAs($registrar)->from('/admin/academic/students')->post('/admin/academic/students/import', [
            'file' => $this->workbook([
                ['Valid Student', 'valid@example.test', '2026-0001', 'BSIT', '', '2026-06-01', '1', 'active'],
                ['Bad Student', 'bad@example.test', '2026-0002', 'UNKNOWN', '', '', '1', 'active'],
            ]),
            'default_password' => 'Temporary#2026',
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseMissing('users', ['email' => 'valid@example.test']);
    }

    public function test_registrar_can_assign_an_existing_student_to_a_section(): void
    {
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);
        $setup = $this->sectionSetup();
        $studentUser = User::factory()->create();
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'program_id' => $setup['program']->id,
            'curriculum_id' => $setup['curriculum']->id,
            'student_number' => '2026-EXISTING',
            'year_level' => 1,
            'status' => 'active',
        ]);

        $this->actingAs($registrar)
            ->get('/admin/academic/students/'.$student->id.'/sections')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/student-section-assignment')->where('sections.0.name', 'BSIT-1A'));

        $this->post('/admin/academic/students/'.$student->id.'/sections', ['section' => 'BSIT-1A'])->assertRedirect();
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'course_offering_id' => $setup['offering']->id, 'status' => 'enrolled']);
    }

    public function test_excel_can_assign_existing_student_records_without_changing_their_account(): void
    {
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);
        $setup = $this->sectionSetup();
        $studentUser = User::factory()->create(['name' => 'Existing Student', 'email' => 'existing@example.test', 'password' => 'ExistingPassword#1']);
        $student = Student::query()->create([
            'user_id' => $studentUser->id,
            'program_id' => $setup['program']->id,
            'curriculum_id' => $setup['curriculum']->id,
            'student_number' => '2026-EXISTING',
            'year_level' => 1,
            'status' => 'active',
        ]);

        $this->actingAs($registrar)->post('/admin/academic/students/import', [
            'file' => $this->workbook([['Existing Student', 'existing@example.test', '2026-EXISTING', 'BSIT', 'BSIT-26', '', '1', 'active', 'BSIT-1A']], true),
        ])->assertRedirect();

        $this->assertSame(1, Student::query()->where('student_number', '2026-EXISTING')->count());
        $this->assertTrue(Hash::check('ExistingPassword#1', $studentUser->fresh()->password));
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'course_offering_id' => $setup['offering']->id, 'status' => 'enrolled']);
    }

    /** @param list<list<string>> $students */
    private function workbook(array $students, bool $friendlyHeaders = false): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Students');
        if ($friendlyHeaders) {
            $sheet->setCellValue('A1', 'CAMPUSONE  |  STUDENT MIGRATION');
            $sheet->setCellValue('A2', 'Enter one student per row below.');
            $sheet->setCellValue('A3', 'Keep the headers unchanged.');
            $sheet->fromArray(['Student Name', 'Email Address', 'Student Number', 'Program Code', 'Curriculum Code (optional)', 'Admission Date (YYYY-MM-DD)', 'Year Level (1-10)', 'Status', 'Section (optional)'], null, 'A4');
        } else {
            $sheet->fromArray(['full_name', 'email', 'student_number', 'program_code', 'curriculum_code', 'admission_date', 'year_level', 'status', 'section']);
        }
        foreach ($students as $index => $row) {
            $sheet->fromArray($row, null, 'A'.($index + ($friendlyHeaders ? 5 : 2)));
        }
        $path = tempnam(sys_get_temp_dir(), 'campusone-students-');
        (new Xlsx($spreadsheet))->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent('students.xlsx', $content);
    }

    /** @return array{program: Program, curriculum: Curriculum, offering: CourseOffering} */
    private function sectionSetup(): array
    {
        $program = Program::query()->create(['code' => 'BSIT', 'name' => 'Information Technology', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);
        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => 'active']);
        $term = AcademicTerm::query()->create(['academic_year_id' => $year->id, 'name' => 'First Semester', 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-20', 'status' => 'active', 'is_current' => true]);
        $curriculum = Curriculum::query()->create(['program_id' => $program->id, 'academic_year_id' => $year->id, 'code' => 'BSIT-26', 'name' => 'BSIT 2026 Curriculum', 'version' => 1, 'status' => 'published']);
        $course = Course::query()->create(['code' => 'IT101', 'title' => 'Introduction to IT', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'lecture_hours' => 2, 'laboratory_hours' => 3, 'status' => 'active']);
        CurriculumCourse::query()->create(['curriculum_id' => $curriculum->id, 'course_id' => $course->id, 'recommended_year_level' => 1, 'recommended_semester' => 'First Semester', 'classification' => 'required']);
        $offering = CourseOffering::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'section' => 'BSIT-1A', 'capacity' => 30, 'enrollment_status' => 'closed']);

        return compact('program', 'curriculum', 'offering');
    }
}
