<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class StudentClassmateController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $enrollments = Enrollment::query()
            ->with(['offering.course', 'offering.academicTerm'])
            ->where('student_id', $student->id)
            ->where('status', 'enrolled')
            ->whereHas('offering.academicTerm', fn ($query) => $query->where('is_current', true)->where('status', 'active'))
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => $enrollment->offering !== null)
            ->unique('course_offering_id');

        $classes = $enrollments->map(function (Enrollment $enrollment): array {
            $offering = $enrollment->offering;
            $classmates = Enrollment::query()
                ->with(['student.user', 'offering'])
                ->where('status', 'enrolled')
                ->whereHas('offering', fn ($query) => $query->where('course_id', $offering->course_id)->where('academic_term_id', $offering->academic_term_id))
                ->get()
                ->unique('student_id')
                ->filter(fn (Enrollment $classmate): bool => $classmate->student_id !== $enrollment->student_id && $classmate->student?->user !== null)
                ->map(fn (Enrollment $classmate): array => [
                    'id' => $classmate->student_id,
                    'name' => $classmate->student->user->name,
                    'section' => $classmate->offering?->section,
                    'photo_url' => $classmate->student->user->profile_photo_path !== null
                        ? route('student.classmates.photo', $classmate->student_id)
                        : null,
                ])->values()->all();

            return [
                'id' => (string) $offering->id,
                'course' => $offering->course?->code.' · '.$offering->course?->title,
                'section' => $offering->section,
                'term' => $offering->academicTerm?->name,
                'classmates' => $classmates,
            ];
        })->values()->all();

        $sections = $enrollments->groupBy(fn (Enrollment $enrollment): string => $enrollment->offering->academic_term_id.'-'.$enrollment->offering->section)
            ->map(function (Collection $sectionEnrollments) use ($student): array {
                $first = $sectionEnrollments->first()->offering;
                $offeringIds = CourseOffering::query()
                    ->where('academic_term_id', $first->academic_term_id)->where('section', $first->section)->pluck('id');
                $classmates = Enrollment::query()->with(['student.user'])
                    ->whereIn('course_offering_id', $offeringIds)->where('status', 'enrolled')
                    ->whereHas('student', fn ($query) => $query->where('program_id', $student->program_id))
                    ->get()->unique('student_id')
                    ->filter(fn (Enrollment $enrollment): bool => $enrollment->student_id !== $student->id && $enrollment->student?->user !== null)
                    ->map(fn (Enrollment $enrollment): array => [
                        'id' => $enrollment->student_id,
                        'name' => $enrollment->student->user->name,
                        'photo_url' => $enrollment->student->user->profile_photo_path !== null ? route('student.classmates.photo', $enrollment->student_id) : null,
                    ])->values()->all();

                return [
                    'id' => $first->academic_term_id.'-'.$first->section,
                    'name' => $first->section,
                    'term' => $first->academicTerm?->name,
                    'subjects' => $sectionEnrollments->map(fn (Enrollment $enrollment): string => $enrollment->offering->course?->code ?? 'Subject')->unique()->values()->all(),
                    'classmates' => $classmates,
                ];
            })->values()->all();

        return Inertia::render('student/classmates', ['sections' => $sections, 'classes' => $classes]);
    }
}
