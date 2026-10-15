<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Academic\RegistrarSectionAssignmentService;
use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\Curriculum;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentSpreadsheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentMigrationController extends Controller
{
    public function template(StudentSpreadsheet $spreadsheet): StreamedResponse
    {
        return $spreadsheet->template();
    }

    public function export(StudentSpreadsheet $spreadsheet): StreamedResponse
    {
        return $spreadsheet->export();
    }

    public function import(Request $request, RegistrarSectionAssignmentService $assignment): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'default_password' => ['nullable', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        $reader = new Xlsx;
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($request->file('file')->getRealPath())->getSheetByName('Students');
        if ($sheet === null) {
            throw ValidationException::withMessages(['file' => 'The workbook must contain a Students sheet. Download the official template and try again.']);
        }

        $rows = $sheet->toArray(null, false, false, true);
        $headerRow = null;
        foreach (array_slice($rows, 0, 10, true) as $rowNumber => $row) {
            $headers = array_map(static function ($value): string {
                $header = strtolower(trim((string) $value));

                return StudentSpreadsheet::HEADER_ALIASES[$header] ?? $header;
            }, array_values($row));

            if ($headers === StudentSpreadsheet::IMPORT_HEADERS) {
                $headerRow = $rowNumber;
                break;
            }
        }
        if ($headerRow === null) {
            throw ValidationException::withMessages(['file' => 'The Students sheet columns do not match the template. Download a fresh template and keep its headers unchanged.']);
        }
        if (count($rows) - $headerRow > 5000) {
            throw ValidationException::withMessages(['file' => 'Upload no more than 5,000 students at a time.']);
        }

        $programs = Program::query()->get()->keyBy(fn (Program $program): string => strtoupper($program->code));
        $curricula = Curriculum::query()->with('program')->get()->keyBy(fn (Curriculum $curriculum): string => strtoupper($curriculum->code));
        $currentTerm = AcademicTerm::query()->where('is_current', true)->where('status', 'active')->first();
        $validatedRows = [];
        $errors = [];
        $seenEmails = [];
        $seenNumbers = [];
        foreach (array_slice($rows, $headerRow, null, true) as $rowNumber => $row) {
            $data = [];
            foreach (StudentSpreadsheet::IMPORT_HEADERS as $index => $header) {
                $data[$header] = trim((string) ($row[Coordinate::stringFromColumnIndex($index + 1)] ?? ''));
            }
            if (implode('', $data) === '') {
                continue;
            }
            $data['email'] = strtolower($data['email']);
            $data['program_code'] = strtoupper($data['program_code']);
            $data['curriculum_code'] = strtoupper($data['curriculum_code']);
            $data['status'] = $data['status'] === '' ? 'active' : strtolower($data['status']);
            $validator = Validator::make($data, [
                'full_name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'student_number' => ['required', 'string', 'max:50'],
                'program_code' => ['required', 'string', 'max:50'],
                'curriculum_code' => ['nullable', 'string', 'max:50'],
                'admission_date' => ['nullable', 'date_format:Y-m-d'],
                'year_level' => ['required', 'integer', 'between:1,10'],
                'status' => ['required', 'in:active,on_leave,graduated,withdrawn,inactive'],
            ]);
            $messages = $validator->errors()->all();
            $existingStudent = Student::query()->with(['user', 'program', 'curriculum'])->where('student_number', $data['student_number'])->first();
            $existingEmailUserId = User::query()->where('email', $data['email'])->value('id');
            if (isset($seenEmails[$data['email']]) || ($existingEmailUserId !== null && $existingEmailUserId !== $existingStudent?->user_id)) {
                $messages[] = 'Email already appears in the system or this workbook.';
            }
            if (isset($seenNumbers[$data['student_number']])) {
                $messages[] = 'Student number already appears in the system or this workbook.';
            }
            $program = $programs->get($data['program_code']);
            $curriculum = $data['curriculum_code'] === '' ? null : $curricula->get($data['curriculum_code']);
            if ($program === null) {
                $messages[] = 'Program code was not found in Academic setup.';
            }
            if ($data['curriculum_code'] !== '' && ($curriculum === null || $curriculum->program_id !== $program?->id)) {
                $messages[] = 'Curriculum code was not found or does not belong to the selected program.';
            }
            if ($existingStudent !== null) {
                if (strtolower((string) $existingStudent->user?->email) !== $data['email']) {
                    $messages[] = 'Student number matches an existing record, but the email does not match that student account.';
                }
                if ($program === null || $program->id !== $existingStudent->program_id) {
                    $messages[] = 'Program code does not match this existing student record.';
                }
                if ($data['section'] === '') {
                    $messages[] = 'Existing students must have a Section value in the workbook to be assigned.';
                }
                if ($curriculum === null) {
                    $curriculum = $existingStudent->curriculum;
                } elseif ($existingStudent->curriculum_id !== null && $curriculum->id !== $existingStudent->curriculum_id) {
                    $messages[] = 'Curriculum code does not match this existing student record.';
                }
            }
            if ($data['section'] !== '') {
                if ($curriculum === null && $program !== null) {
                    $publishedCurricula = $program->curricula()->where('status', 'published')->get();
                    $curriculum = $publishedCurricula->count() === 1 ? $publishedCurricula->first() : null;
                }
                if ($currentTerm === null) {
                    $messages[] = 'A current active academic term is required to assign a section.';
                } elseif ($curriculum === null) {
                    $messages[] = 'Set a valid Curriculum Code when assigning a section, or publish exactly one curriculum for this program.';
                } elseif ($assignment->offeringsFor($curriculum, $currentTerm, $data['section'])->isEmpty()) {
                    $messages[] = 'Section was not found for this curriculum in the current active term.';
                }
            }
            if ($messages !== []) {
                $errors[] = 'Row '.$rowNumber.': '.implode(' ', $messages);

                continue;
            }
            $seenEmails[$data['email']] = true;
            $seenNumbers[$data['student_number']] = true;
            $validatedRows[] = [$data, $program, $curriculum, $existingStudent];
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 15)).(count($errors) > 15 ? ' Additional row errors were omitted.' : '')]);
        }
        if ($validatedRows === []) {
            throw ValidationException::withMessages(['file' => 'The workbook has no student rows to import.']);
        }
        if (collect($validatedRows)->contains(fn (array $row): bool => $row[3] === null) && ! $request->filled('default_password')) {
            throw ValidationException::withMessages(['default_password' => 'A temporary password is required when the workbook contains new student accounts.']);
        }

        $result = DB::transaction(function () use ($validatedRows, $request, $assignment, $currentTerm): array {
            $users = [];
            $assignedStudents = 0;
            $enrollmentsAdded = 0;
            foreach ($validatedRows as [$data, $program, $curriculum, $existingStudent]) {
                if ($existingStudent !== null) {
                    $student = $existingStudent;
                    if ($student->curriculum_id === null && $curriculum !== null) {
                        $student->update(['curriculum_id' => $curriculum->id]);
                    }
                } else {
                    $user = User::query()->create(['name' => $data['full_name'], 'email' => $data['email'], 'password' => $request->string('default_password')->toString(), 'must_change_password' => true]);
                    $student = Student::query()->create([
                        'user_id' => $user->id, 'program_id' => $program->id, 'curriculum_id' => $curriculum?->id,
                        'student_number' => $data['student_number'], 'admission_date' => $data['admission_date'] ?: null,
                        'year_level' => (int) $data['year_level'], 'status' => $data['status'],
                    ]);
                    $users[] = $user;
                }
                if ($data['section'] !== '' && $currentTerm !== null && $curriculum !== null) {
                    try {
                        $enrollmentsAdded += $assignment->assign($student, $curriculum, $currentTerm, $data['section']);
                        $assignedStudents++;
                    } catch (ValidationException $exception) {
                        throw ValidationException::withMessages(['file' => collect($exception->errors())->flatten()->implode(' ')]);
                    }
                }
            }
            AuditLog::record($request->user(), 'registrar.students_imported', 'student', 'Registrar imported student accounts and assigned existing students from a spreadsheet.', [
                'new_accounts' => count($users),
                'section_assignments' => $assignedStudents,
                'enrollments_added' => $enrollmentsAdded,
            ]);

            return ['users' => $users, 'section_assignments' => $assignedStudents, 'enrollments_added' => $enrollmentsAdded];
        });

        foreach ($result['users'] as $user) {
            $user->sendEmailVerificationNotification();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => count($result['users']).' new accounts created; '.$result['section_assignments'].' students assigned to sections ('.$result['enrollments_added'].' subject enrollments). Existing account passwords were kept.']);

        return back();
    }
}
