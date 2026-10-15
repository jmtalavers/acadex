<?php

namespace App\Actions\Academic;

use App\Models\AcademicTerm;
use App\Models\CourseOffering;
use App\Models\CoursePrerequisite;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentEnrollmentService
{
    /**
     * Return a clear reason when the student cannot register for an offering.
     */
    public function ineligibilityReason(Student $student, CourseOffering $offering): ?string
    {
        $term = $offering->academicTerm;
        $today = now()->toDateString();

        if (! $student->user()->value('is_active') || $student->status !== 'active') {
            return 'Your student account is not active for registration.';
        }
        if ($term === null || ! $term->is_current || $term->status !== 'active') {
            return 'This is not the active academic term.';
        }
        if ($term->enrollment_opens_on === null || $term->enrollment_closes_on === null
            || $today < $term->enrollment_opens_on->toDateString() || $today > $term->enrollment_closes_on->toDateString()) {
            return 'The registration period is currently closed.';
        }
        if ($offering->faculty_id === null) {
            return 'The faculty assignment is awaiting Department Head proposal and School Administrator approval.';
        }
        if ($offering->enrollment_status !== 'open') {
            return 'Registration is closed for this section.';
        }

        $existing = $student->enrollments()->whereIn('status', ['enrolled', 'pending'])
            ->whereHas('offering', fn ($query) => $query->where('academic_term_id', $term->id)->where('course_id', $offering->course_id))->exists();
        if ($existing) {
            return 'You are already registered for this subject in the current term.';
        }
        if ($student->enrollments()->where('course_offering_id', $offering->id)->where('status', '!=', 'dropped')->exists()) {
            return 'This class already has a completed enrollment record.';
        }
        if ($offering->enrollments()->whereIn('status', ['enrolled', 'pending'])->count() >= $offering->capacity) {
            return 'This section has reached its enrollment capacity.';
        }
        if ($this->hasScheduleConflict($student, $offering)) {
            return 'This section conflicts with a class already on your schedule.';
        }

        foreach (CoursePrerequisite::query()->where('course_id', $offering->course_id)->with('prerequisiteCourse')->get() as $rule) {
            $prerequisite = $rule->prerequisiteCourse;
            if ($prerequisite === null) {
                continue;
            }
            $type = $rule->type;
            $met = $type === 'co_requisite' && $student->enrollments()
                ->whereIn('status', ['enrolled', 'pending'])
                ->whereHas('offering', fn ($query) => $query->where('academic_term_id', $term->id)->where('course_id', $prerequisite->id))
                ->exists();
            if (! $met && ! $this->hasPassedCourse($student, (int) $prerequisite->id, $term)) {
                return $type === 'co_requisite'
                    ? "Register for co-requisite {$prerequisite->code} in this term first."
                    : "Complete prerequisite {$prerequisite->code} with a passing published grade first.";
            }
        }

        return null;
    }

    public function enroll(Student $student, int $offeringId): void
    {
        DB::transaction(function () use ($student, $offeringId): void {
            $offering = CourseOffering::query()->lockForUpdate()->with(['course.prerequisites', 'academicTerm'])->findOrFail($offeringId);
            $reason = $this->ineligibilityReason($student, $offering);
            if ($reason !== null) {
                throw ValidationException::withMessages(['course_offering' => $reason]);
            }

            $priorRecord = $student->enrollments()->where('course_offering_id', $offering->id)->first();
            if ($priorRecord !== null && $priorRecord->status === 'dropped') {
                $priorRecord->update(['status' => 'enrolled', 'final_grade' => null, 'grade_published_at' => null]);
            } elseif ($priorRecord === null) {
                $student->enrollments()->create(['course_offering_id' => $offering->id, 'status' => 'enrolled']);
            }
        });
    }

    public function drop(Student $student, int $enrollmentId): void
    {
        DB::transaction(function () use ($student, $enrollmentId): void {
            $enrollment = $student->enrollments()->with('offering.academicTerm')->lockForUpdate()->findOrFail($enrollmentId);
            $term = $enrollment->offering?->academicTerm;
            if ($enrollment->status !== 'enrolled' || $term === null || $term->enrollment_closes_on === null || now()->toDateString() > $term->enrollment_closes_on->toDateString()) {
                throw ValidationException::withMessages(['enrollment' => 'This class can no longer be dropped online. Contact the Registrar for assistance.']);
            }
            $enrollment->update(['status' => 'dropped']);
        });
    }

    private function hasPassedCourse(Student $student, int $courseId, AcademicTerm $currentTerm): bool
    {
        return $student->enrollments()
            ->join('course_offerings', 'course_offerings.id', '=', 'enrollments.course_offering_id')
            ->join('academic_terms', 'academic_terms.id', '=', 'course_offerings.academic_term_id')
            ->where('course_offerings.course_id', $courseId)
            ->where('academic_terms.ends_on', '<', $currentTerm->starts_on->toDateString())
            ->whereNotNull('enrollments.final_grade')
            ->whereNotNull('enrollments.grade_published_at')
            ->whereIn('enrollments.status', ['enrolled', 'completed'])
            ->get(['enrollments.final_grade'])
            ->contains(fn (object $enrollment): bool => $this->passing((string) $enrollment->final_grade));
    }

    private function passing(string $grade): bool
    {
        if (strtoupper($grade) === 'P') {
            return true;
        }

        return is_numeric($grade) && (float) $grade <= 3.0;
    }

    private function hasScheduleConflict(Student $student, CourseOffering $offering): bool
    {
        if ($offering->meeting_days === null || $offering->starts_at === null || $offering->ends_at === null) {
            return false;
        }

        $days = self::days($offering->meeting_days);
        $current = $student->enrollments()->with('offering')
            ->whereIn('status', ['enrolled', 'pending'])
            ->whereHas('offering', fn ($query) => $query->where('academic_term_id', $offering->academic_term_id))
            ->get();

        foreach ($current as $enrollment) {
            $other = $enrollment->offering;
            if ($other === null || $other->meeting_days === null || $other->starts_at === null || $other->ends_at === null) {
                continue;
            }
            if (array_intersect($days, self::days($other->meeting_days)) === []) {
                continue;
            }
            if (substr((string) $offering->starts_at, 0, 5) < substr((string) $other->ends_at, 0, 5)
                && substr((string) $offering->ends_at, 0, 5) > substr((string) $other->starts_at, 0, 5)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function days(string $pattern): array
    {
        return match ($pattern) {
            'MWF' => ['M', 'W', 'F'],
            'TTh' => ['T', 'H'],
            'MW' => ['M', 'W'],
            'TThSat' => ['T', 'H', 'S'],
            default => [],
        };
    }
}
