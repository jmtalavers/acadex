<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\CourseOffering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegistrarGradeSubmissionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->hasAnyRole([Role::Registrar, Role::SchoolAdministrator]), 403);
        $offerings = CourseOffering::query()->with(['course', 'academicTerm', 'faculty.user', 'enrollments' => fn ($query) => $query->with('student.user')->whereIn('status', ['enrolled', 'completed'])->orderBy('student_id')])
            ->whereIn('grade_submission_status', ['submitted', 'returned', 'approved', 'published'])
            ->orderByRaw("CASE grade_submission_status WHEN 'submitted' THEN 0 WHEN 'returned' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->orderByDesc('grade_submitted_at')->paginate(20)->through(fn (CourseOffering $offering): array => [
                'id' => $offering->id,
                'course' => $offering->course?->code.' · '.$offering->course?->title,
                'section' => $offering->section,
                'term' => $offering->academicTerm?->name,
                'faculty' => $offering->faculty?->user?->name ?? 'Unassigned',
                'status' => $offering->grade_submission_status,
                'submitted_at' => $offering->grade_submitted_at?->format('M j, Y g:i A'),
                'review_note' => $offering->grade_review_note,
                'students' => $offering->enrollments->map(fn ($enrollment): array => [
                    'id' => $enrollment->id,
                    'student_number' => $enrollment->student?->student_number,
                    'name' => $enrollment->student?->user?->name,
                    'grade' => $enrollment->final_grade,
                ])->values()->all(),
            ]);

        return Inertia::render('registrar/grade-submissions', ['submissions' => $offerings]);
    }

    public function approve(Request $request, int $offering): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole([Role::Registrar, Role::SchoolAdministrator]), 403);
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $offering, $data): void {
            $class = CourseOffering::query()->lockForUpdate()->findOrFail($offering);
            abort_unless($class->grade_submission_status === 'submitted', 409, 'Only submitted grade sheets can be approved.');
            $this->ensureCompleteGradeSheet($class);
            $class->update(['grade_submission_status' => 'approved', 'grade_reviewed_at' => now(), 'grade_reviewed_by' => $request->user()->id, 'grade_review_note' => $data['review_note'] ?? null]);
            AuditLog::record($request->user(), 'registrar.grade_sheet_approved', 'course_offering', 'Registrar approved a faculty grade sheet for release.', ['offering_id' => $class->id]);
        });

        return back()->with('success', 'Grade sheet approved. Review it once more, then publish it to students when ready.');
    }

    public function returnToFaculty(Request $request, int $offering): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole([Role::Registrar, Role::SchoolAdministrator]), 403);
        $data = $request->validate(['review_note' => ['required', 'string', 'min:5', 'max:1000']]);
        $class = CourseOffering::query()->findOrFail($offering);
        abort_unless($class->grade_submission_status === 'submitted', 409, 'Only submitted grade sheets can be returned.');
        $class->update(['grade_submission_status' => 'returned', 'grade_reviewed_at' => now(), 'grade_reviewed_by' => $request->user()->id, 'grade_review_note' => $data['review_note']]);
        AuditLog::record($request->user(), 'registrar.grade_sheet_returned', 'course_offering', 'Registrar returned a grade sheet to faculty for correction.', ['offering_id' => $class->id]);

        return back()->with('success', 'Grade sheet returned to faculty with your review note.');
    }

    public function publish(Request $request, int $offering): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole([Role::Registrar, Role::SchoolAdministrator]), 403);
        DB::transaction(function () use ($request, $offering): void {
            $class = CourseOffering::query()->lockForUpdate()->findOrFail($offering);
            abort_unless($class->grade_submission_status === 'approved', 409, 'Approve the grade sheet before publishing it.');
            $this->ensureCompleteGradeSheet($class);
            $count = $class->enrollments()->whereIn('status', ['enrolled', 'completed'])->update(['grade_published_at' => now(), 'updated_at' => now()]);
            $class->update(['grade_submission_status' => 'published']);
            AuditLog::record($request->user(), 'registrar.grades_published', 'course_offering', 'Registrar published an approved subject grade sheet to students.', ['offering_id' => $class->id, 'grade_count' => $count]);
        });

        return back()->with('success', 'Approved grades are now available to students.');
    }

    private function ensureCompleteGradeSheet(CourseOffering $class): void
    {
        $roster = $class->enrollments()->whereIn('status', ['enrolled', 'completed'])->get(['final_grade']);
        if ($roster->isEmpty() || $roster->contains(fn ($enrollment): bool => $enrollment->final_grade === null)) {
            throw ValidationException::withMessages(['grades' => 'Every enrolled student must have a grade before this grade sheet can move forward.']);
        }
    }
}
