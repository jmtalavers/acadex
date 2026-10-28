<?php

namespace App\Http\Controllers;

use App\Models\CampusAnnouncement;
use App\Models\CampusAnnouncementImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudentPortalController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $student = DB::table('students')
            ->join('programs', 'programs.id', '=', 'students.program_id')
            ->where('students.user_id', $request->user()->id)
            ->leftJoin('curricula', 'curricula.id', '=', 'students.curriculum_id')
            ->leftJoin('departments', 'departments.id', '=', 'programs.department_id')
            ->select('students.id', 'students.student_number', 'students.gender', 'students.year_level', 'students.status', 'students.admission_date', 'programs.name as program', 'programs.code as program_code', 'curricula.name as curriculum', 'departments.name as department')
            ->first();

        $currentTerm = DB::table('academic_terms')
            ->leftJoin('academic_years', 'academic_years.id', '=', 'academic_terms.academic_year_id')
            ->where('academic_terms.is_current', true)
            ->select('academic_terms.name', 'academic_years.name as academic_year')
            ->first();

        $enrollments = $student === null ? collect() : DB::table('enrollments')
            ->join('course_offerings', 'course_offerings.id', '=', 'enrollments.course_offering_id')
            ->join('courses', 'courses.id', '=', 'course_offerings.course_id')
            ->join('academic_terms', 'academic_terms.id', '=', 'course_offerings.academic_term_id')
            ->where('enrollments.student_id', $student->id)
            ->leftJoin('faculties', 'faculties.id', '=', 'course_offerings.faculty_id')
            ->leftJoin('users as faculty_users', 'faculty_users.id', '=', 'faculties.user_id')
            ->orderByDesc('academic_terms.starts_on')->orderBy('courses.code')
            ->select('enrollments.id', 'course_offerings.id as offering_id', 'courses.code', 'courses.title', 'courses.total_units as units', 'section', 'schedule', 'room', 'academic_terms.name as term', DB::raw('COALESCE(faculty_users.name, course_offerings.instructor) as instructor'), 'enrollments.status')
            ->selectRaw('CASE WHEN grade_published_at IS NOT NULL AND grade_published_at <= ? THEN final_grade ELSE NULL END AS grade', [now()])
            ->get();

        return Inertia::render('dashboard', [
            'section' => $request->routeIs('student.dashboard') ? 'dashboard' : $request->route()->getName(),
            'student' => $student,
            'currentTerm' => $currentTerm,
            'enrollments' => $enrollments,
            'announcements' => CampusAnnouncement::query()->with('images')
                ->whereNotNull('published_at')->where('published_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByDesc('published_at')->orderByDesc('id')->paginate(10)->withQueryString()
                ->through(fn (CampusAnnouncement $post): array => [
                    'id' => $post->id, 'title' => $post->title, 'body' => $post->body,
                    'category' => $post->category, 'published_at' => $post->published_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                    'images' => $post->images->map(fn (CampusAnnouncementImage $image): array => ['id' => $image->id, 'url' => route('campus-announcement-images.show', $image), 'alt' => $image->alt_text ?? $post->title])->all(),
                ]),
        ]);
    }
}
