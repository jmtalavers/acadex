<?php

namespace App\Actions\Academic;

use App\Models\AcademicTerm;
use App\Models\CourseOffering;
use App\Models\Curriculum;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarSectionAssignmentService
{
    /** @return Collection<int, CourseOffering> */
    public function offeringsFor(Curriculum $curriculum, AcademicTerm $term, string $section): Collection
    {
        $courseIds = $curriculum->courseEntries()->pluck('course_id');

        return CourseOffering::query()->with('course')
            ->where('academic_term_id', $term->id)
            ->where('section', trim($section))
            ->whereIn('course_id', $courseIds)
            ->orderBy('course_id')
            ->get();
    }

    public function assign(Student $student, Curriculum $curriculum, AcademicTerm $term, string $section): int
    {
        if ($student->status !== 'active' || ! $student->user()->value('is_active')) {
            throw ValidationException::withMessages(['section' => 'Only active student records can be assigned to a section.']);
        }
        if ($student->program_id !== $curriculum->program_id) {
            throw ValidationException::withMessages(['section' => 'The selected curriculum does not belong to this student’s program.']);
        }
        if (! $term->is_current || $term->status !== 'active') {
            throw ValidationException::withMessages(['section' => 'Students can only be assigned to sections in the current active term.']);
        }

        return DB::transaction(function () use ($student, $curriculum, $term, $section): int {
            $offerings = $this->offeringsFor($curriculum, $term, $section);
            if ($offerings->isEmpty()) {
                throw ValidationException::withMessages(['section' => 'No subject offerings in this section match the student’s curriculum for the current term.']);
            }

            $offeringIds = $offerings->pluck('id')->all();
            $lockedOfferings = CourseOffering::query()->whereIn('id', $offeringIds)->orderBy('id')->lockForUpdate()->get();
            $added = 0;
            foreach ($lockedOfferings as $offering) {
                $existing = Enrollment::query()->where('student_id', $student->id)->where('course_offering_id', $offering->id)->first();
                if ($existing !== null && in_array($existing->status, ['enrolled', 'completed'], true)) {
                    continue;
                }

                $otherCourseEnrollment = Enrollment::query()->where('student_id', $student->id)
                    ->whereIn('status', ['enrolled', 'pending'])
                    ->whereHas('offering', fn ($query) => $query->where('academic_term_id', $term->id)->where('course_id', $offering->course_id)->where('id', '!=', $offering->id))
                    ->exists();
                if ($otherCourseEnrollment) {
                    throw ValidationException::withMessages(['section' => 'The student already has a different section for '.$offering->course?->code.'. Resolve that enrollment before assigning this section.']);
                }

                $seatsTaken = $offering->enrollments()->whereIn('status', ['enrolled', 'pending'])->count();
                if ($seatsTaken >= $offering->capacity) {
                    throw ValidationException::withMessages(['section' => 'Section '.$section.' is full for '.$offering->course?->code.'. No changes were made.']);
                }

                if ($existing !== null) {
                    $existing->update(['status' => 'enrolled', 'final_grade' => null, 'grade_published_at' => null]);
                } else {
                    $student->enrollments()->create(['course_offering_id' => $offering->id, 'status' => 'enrolled']);
                }
                $added++;
            }

            return $added;
        });
    }
}
