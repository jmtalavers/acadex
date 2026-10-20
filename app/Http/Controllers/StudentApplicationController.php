<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Curriculum;
use App\Models\Program;
use App\Models\StudentApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentApplicationController extends Controller
{
    public function status(Request $request): Response
    {
        $application = $request->user()->studentApplication()->with('requestedProgram')->firstOrFail();

        return Inertia::render('student/application-status', ['application' => [
            'status' => $application->status,
            'program' => $application->requestedProgram->code.' · '.$application->requestedProgram->name,
            'entryType' => str($application->entry_type)->replace('_', ' ')->title()->toString(),
            'yearLevel' => $application->requested_year_level,
            'submittedAt' => $application->submitted_at->format('M j, Y'),
            'registrarNote' => $application->registrar_note,
        ]]);
    }

    public function index(): Response
    {
        return Inertia::render('registrar/student-applications', [
            'applications' => StudentApplication::query()->with(['user:id,name,email', 'requestedProgram:id,code,name'])
                ->latest('submitted_at')->paginate(20)->through(fn (StudentApplication $application): array => [
                    'id' => $application->id, 'name' => $application->user->name, 'email' => $application->user->email,
                    'program' => $application->requestedProgram->code.' · '.$application->requestedProgram->name,
                    'requested_program_id' => $application->requested_program_id,
                    'entry_type' => $application->entry_type, 'requested_year_level' => $application->requested_year_level,
                    'contact_number' => $application->contact_number, 'applicant_note' => $application->applicant_note,
                    'status' => $application->status, 'submitted_at' => $application->submitted_at->format('M j, Y'),
                ]),
            'programs' => Program::query()->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name']),
            'curricula' => Curriculum::query()->where('status', 'published')->with('program:id')->orderBy('name')->get(['id', 'program_id', 'code', 'name']),
        ]);
    }

    public function approve(Request $request, StudentApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'student_number' => ['required', 'string', 'max:40', Rule::unique('students', 'student_number')],
            'program_id' => ['required', 'integer', Rule::exists('programs', 'id')->where('status', 'active')],
            'curriculum_id' => ['required', 'integer', Rule::exists('curricula', 'id')->where('status', 'published')],
            'year_level' => ['required', 'integer', 'between:1,10'],
            'admission_date' => ['nullable', 'date', 'before_or_equal:today'],
            'registrar_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $application, $data): void {
            $locked = StudentApplication::query()->lockForUpdate()->with('user')->findOrFail($application->id);
            abort_unless($locked->status === 'pending', 409, 'This application has already been reviewed.');
            $curriculum = Curriculum::query()->whereKey($data['curriculum_id'])
                ->where('program_id', $data['program_id'])->where('status', 'published')->firstOrFail();
            $locked->user->student()->create([
                'program_id' => $data['program_id'], 'curriculum_id' => $curriculum->id,
                'student_number' => $data['student_number'], 'admission_date' => $data['admission_date'] ?? now()->toDateString(),
                'year_level' => $data['year_level'], 'status' => 'active',
            ]);
            $locked->user->update(['is_active' => true]);
            $locked->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'registrar_note' => $data['registrar_note'] ?? null]);
            AuditLog::record($request->user(), 'student_application.approved', 'student_application', 'Registrar approved an applicant and created the official student record.', [
                'application_id' => $locked->id,
                'student_user_id' => $locked->user_id,
                'student_number' => $data['student_number'],
                'program_id' => $data['program_id'],
                'curriculum_id' => $curriculum->id,
            ]);
        });

        return back()->with('success', 'Application approved. Assign the student to a section or individual subject offerings from Academic Setup.');
    }

    public function reject(Request $request, StudentApplication $application): RedirectResponse
    {
        $data = $request->validate(['registrar_note' => ['required', 'string', 'min:5', 'max:1000']]);
        abort_unless($application->status === 'pending', 409, 'This application has already been reviewed.');
        $application->update(['status' => 'rejected', 'registrar_note' => $data['registrar_note'], 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        AuditLog::record($request->user(), 'student_application.rejected', 'student_application', 'Registrar rejected a student application.', [
            'application_id' => $application->id,
            'applicant_user_id' => $application->user_id,
        ]);

        return back()->with('success', 'Application rejected. The applicant can view the Registrar’s note.');
    }
}
