<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\Request;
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
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => $enrollment->offering !== null)
            ->unique(fn (Enrollment $enrollment): string => $enrollment->offering->course_id.'-'.$enrollment->offering->academic_term_id);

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
                'id' => $offering->course_id.'-'.$offering->academic_term_id,
                'course' => $offering->course?->code.' · '.$offering->course?->title,
                'term' => $offering->academicTerm?->name,
                'classmates' => $classmates,
            ];
        })->values()->all();

        return Inertia::render('student/classmates', ['classes' => $classes]);
    }
}
