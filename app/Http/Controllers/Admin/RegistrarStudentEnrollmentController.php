<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Academic\RegistrarSectionAssignmentService;
use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\CourseOffering;
use App\Models\Curriculum;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegistrarStudentEnrollmentController extends Controller
{
    public function show(int $student): Response
    {
        $record = Student::query()->with(['user', 'program', 'curriculum'])->findOrFail($student);
        $term = AcademicTerm::query()->with('academicYear')->where('is_current', true)->where('status', 'active')->first();
        $curriculum = $this->curriculumFor($record);
        $sections = collect();
        $subjectOptions = collect();
        if ($term !== null && $curriculum !== null) {
            $courseIds = $curriculum->courseEntries()->pluck('course_id');
            $sections = CourseOffering::query()->with(['course', 'faculty.user'])
                ->withCount(['enrollments as seats_taken' => fn ($query) => $query->whereIn('status', ['enrolled', 'pending'])])
                ->where('academic_term_id', $term->id)->whereIn('course_id', $courseIds)->orderBy('section')->orderBy('course_id')->get()
                ->groupBy('section')->map(function ($offerings, string $section) use ($record): array {
                    return [
                        'name' => $section,
                        'courses' => $offerings->map(fn ($offering): array => [
                            'code' => $offering->course?->code ?? '—',
                            'title' => $offering->course?->title ?? '',
                            'faculty' => $offering->faculty?->user?->name ?? $offering->instructor ?? 'To be assigned',
                            'seats' => $offering->seats_taken.'/'.$offering->capacity,
                            'full' => $offering->seats_taken >= $offering->capacity,
                        ])->values()->all(),
                        'current' => $record->enrollments()->whereIn('status', ['enrolled', 'pending'])
                            ->whereIn('course_offering_id', $offerings->pluck('id'))->exists(),
                    ];
                })->values();

            $existing = $record->enrollments()->with('offering.course')
                ->whereIn('status', ['enrolled', 'pending', 'completed'])
                ->whereHas('offering', fn ($query) => $query->where('academic_term_id', $term->id))
                ->get();
            $subjectOptions = CourseOffering::query()->with(['course', 'faculty.user'])
                ->withCount(['enrollments as seats_taken' => fn ($query) => $query->whereIn('status', ['enrolled', 'pending'])])
                ->where('academic_term_id', $term->id)->whereIn('course_id', $courseIds)
                ->orderBy('course_id')->orderBy('section')->get()
                ->groupBy('course_id')->map(function ($offerings) use ($existing): array {
                    $first = $offerings->first();
                    $current = $existing->first(fn ($enrollment) => $enrollment->offering?->course_id === $first->course_id);

                    return [
                        'id' => $first->course_id,
                        'code' => $first->course?->code,
                        'title' => $first->course?->title,
                        'current' => $current ? ['offering_id' => $current->course_offering_id, 'section' => $current->offering?->section, 'status' => $current->status] : null,
                        'offerings' => $offerings->map(fn (CourseOffering $offering): array => [
                            'id' => $offering->id,
                            'section' => $offering->section,
                            'faculty' => $offering->faculty?->user?->name ?? $offering->instructor ?? 'To be assigned',
                            'seats' => $offering->seats_taken.'/'.$offering->capacity,
                            'full' => $offering->seats_taken >= $offering->capacity,
                            'open' => $offering->enrollment_status === 'open',
                        ])->values()->all(),
                    ];
                })->values();
        }

        return Inertia::render('admin/student-section-assignment', [
            'student' => [
                'id' => $record->id,
                'name' => $record->user?->name ?? 'Student',
                'number' => $record->student_number,
                'program' => $record->program?->code.' · '.$record->program?->name,
                'curriculum' => $curriculum?->name ?? null,
            ],
            'term' => $term ? $term->name.' · '.($term->academicYear?->name ?? '') : null,
            'sections' => $sections,
            'subjects' => $subjectOptions,
            'canAssign' => $record->status === 'active' && $record->user?->is_active && $term !== null && $curriculum !== null,
            'setupMessage' => $term === null
                ? 'Set an active current academic term before assigning a student.'
                : ($curriculum === null ? 'Assign a curriculum to this student before assigning a section.' : null),
        ]);
    }

    public function assignSubjects(Request $request, int $student): RedirectResponse
    {
        $data = $request->validate([
            'offering_ids' => ['required', 'array', 'min:1', 'max:30'],
            'offering_ids.*' => ['required', 'integer', 'distinct', 'exists:course_offerings,id'],
        ]);
        $record = Student::query()->with('curriculum')->findOrFail($student);
        $curriculum = $this->curriculumFor($record);
        $term = AcademicTerm::query()->where('is_current', true)->where('status', 'active')->first();
        if ($curriculum === null || $term === null) {
            throw ValidationException::withMessages(['offering_ids' => 'A student curriculum and active current term are required before subject assignment.']);
        }
        if ($record->status !== 'active' || ! $record->user()->value('is_active')) {
            throw ValidationException::withMessages(['offering_ids' => 'Only active student records can be assigned to subjects.']);
        }

        $courseIds = $curriculum->courseEntries()->pluck('course_id');
        $added = DB::transaction(function () use ($data, $record, $term, $courseIds, $request): int {
            $offerings = CourseOffering::query()->with('course')->whereIn('id', $data['offering_ids'])->orderBy('id')->lockForUpdate()->get();
            if ($offerings->count() !== count($data['offering_ids']) || $offerings->contains(fn (CourseOffering $offering): bool => $offering->academic_term_id !== $term->id || ! $courseIds->contains($offering->course_id))) {
                throw ValidationException::withMessages(['offering_ids' => 'Choose current-term subject sections from the student curriculum.']);
            }
            if ($offerings->pluck('course_id')->unique()->count() !== $offerings->count()) {
                throw ValidationException::withMessages(['offering_ids' => 'Choose only one section for each subject.']);
            }

            $added = 0;
            $movedFrom = [];
            foreach ($offerings as $offering) {
                if ($offering->enrollment_status !== 'open') {
                    throw ValidationException::withMessages(['offering_ids' => 'Section '.$offering->section.' for '.$offering->course?->code.' is closed for enrollment.']);
                }
                $sameCourseEnrollments = $record->enrollments()->whereIn('status', ['enrolled', 'pending', 'completed'])
                    ->whereHas('offering', fn ($query) => $query->where('academic_term_id', $term->id)->where('course_id', $offering->course_id)->where('id', '<>', $offering->id))
                    ->with('offering')->get();
                if ($sameCourseEnrollments->contains(fn ($enrollment) => $enrollment->status === 'completed')) {
                    throw ValidationException::withMessages(['offering_ids' => 'The student has already completed '.$offering->course?->code.' this term.']);
                }
                $existing = $record->enrollments()->where('course_offering_id', $offering->id)->first();
                if ($existing !== null && in_array($existing->status, ['enrolled', 'completed'], true)) {
                    continue;
                }
                foreach ($sameCourseEnrollments as $previous) {
                    $previous->update(['status' => 'dropped', 'final_grade' => null, 'grade_published_at' => null]);
                    $movedFrom[] = ['course_id' => $offering->course_id, 'offering_id' => $previous->course_offering_id];
                }
                $seatsTaken = $offering->enrollments()->whereIn('status', ['enrolled', 'pending'])
                    ->when($existing !== null, fn ($query) => $query->where('id', '<>', $existing->id))
                    ->count();
                if ($seatsTaken >= $offering->capacity) {
                    throw ValidationException::withMessages(['offering_ids' => 'Section '.$offering->section.' is full for '.$offering->course?->code.'. No changes were made.']);
                }
                if ($existing !== null) {
                    $existing->update(['status' => 'enrolled', 'final_grade' => null, 'grade_published_at' => null]);
                } else {
                    $record->enrollments()->create(['course_offering_id' => $offering->id, 'status' => 'enrolled']);
                }
                $added++;
            }

            AuditLog::record($request->user(), 'registrar.irregular_subjects_assigned', 'student', 'Registrar assigned current-term subject offerings individually.', [
                'student_id' => $record->id,
                'academic_term_id' => $term->id,
                'offering_ids' => $offerings->pluck('id')->all(),
                'moved_from' => $movedFrom,
                'enrollments_added' => $added,
            ]);

            return $added;
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => $added.' subject enrollment(s) added.']);

        return redirect()->route('admin.academic.students.sections', $record->id);
    }

    public function store(Request $request, int $student, RegistrarSectionAssignmentService $assignment): RedirectResponse
    {
        $data = $request->validate(['section' => ['required', 'string', 'max:40']]);
        $record = Student::query()->with('curriculum')->findOrFail($student);
        $curriculum = $this->curriculumFor($record);
        $term = AcademicTerm::query()->where('is_current', true)->where('status', 'active')->first();
        if ($curriculum === null || $term === null) {
            throw ValidationException::withMessages(['section' => 'A student curriculum and active current term are required before section assignment.']);
        }

        $count = DB::transaction(function () use ($record, $curriculum, $term, $data, $assignment, $request): int {
            if ($record->curriculum_id === null) {
                $record->update(['curriculum_id' => $curriculum->id]);
            }
            $count = $assignment->assign($record, $curriculum, $term, $data['section']);
            AuditLog::record($request->user(), 'registrar.student_section_assigned', 'student', 'Registrar assigned a student to a section for the current term.', [
                'student_id' => $record->id,
                'section' => $data['section'],
                'academic_term_id' => $term->id,
                'enrollments_added' => $count,
            ]);

            return $count;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Student assigned to section '.$data['section'].' ('.$count.' subject enrollments added).']);

        return redirect()->route('admin.academic.students.sections', $record->id);
    }

    private function curriculumFor(Student $student): ?Curriculum
    {
        if ($student->curriculum !== null) {
            return $student->curriculum;
        }

        $published = Curriculum::query()->where('program_id', $student->program_id)->where('status', 'published')->get();

        return $published->count() === 1 ? $published->first() : null;
    }
}
