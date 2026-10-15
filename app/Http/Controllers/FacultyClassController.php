<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CourseAnnouncement;
use App\Models\CourseAnnouncementComment;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FacultyClassController extends Controller
{
    public function gradebook(Request $request): Response
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $classes = CourseOffering::query()
            ->with(['course', 'academicTerm', 'enrollments' => fn ($query) => $query->with('student.user')->whereIn('status', ['enrolled', 'completed'])->orderBy('student_id')])
            ->where('faculty_id', $faculty->id)
            ->orderByDesc('academic_term_id')
            ->get();

        return Inertia::render('faculty/grades', ['classes' => $classes->map(fn (CourseOffering $class): array => [
            'id' => $class->id,
            'course' => $class->course?->code.' · '.$class->course?->title,
            'section' => $class->section,
            'term' => $class->academicTerm?->name,
            'students' => $class->enrollments->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->id,
                'student_number' => $enrollment->student?->student_number,
                'name' => $enrollment->student?->user?->name,
                'grade' => $enrollment->final_grade,
                'published' => $enrollment->grade_published_at !== null,
            ])->all(),
        ])->all()]);
    }

    public function index(Request $request): Response
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $classes = CourseOffering::query()->with(['course', 'academicTerm'])->withCount('enrollments')->where('faculty_id', $faculty->id)->orderByDesc('academic_term_id')->get();

        return Inertia::render('faculty/classes', ['classes' => $classes->map(fn (CourseOffering $class): array => ['id' => $class->id, 'course' => $class->course?->code.' · '.$class->course?->title, 'section' => $class->section, 'term' => $class->academicTerm?->name, 'students' => $class->enrollments_count])->all()]);
    }

    public function show(Request $request, int $offering): Response
    {
        $class = $this->assignedClass($request, $offering);
        $class->load('course', 'academicTerm');

        $posts = CourseAnnouncement::query()->with(['comments.user', 'reactions', 'images'])->where('course_offering_id', $class->id)->orderByDesc('published_at')->orderByDesc('id')->get()->map(fn (CourseAnnouncement $post): array => [
            'id' => $post->id, 'title' => $post->title, 'body' => $post->body, 'post_type' => $post->post_type,
            'resource_url' => $post->resource_url, 'published_at' => $post->published_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
            'images' => $post->images->map(fn ($image): array => ['id' => $image->id, 'url' => route('course-announcement-images.show', $image), 'alt' => $image->alt_text ?? $post->title])->all(),
            'own' => $post->faculty_id === $class->faculty_id,
            'comments' => $post->comments->map(fn (CourseAnnouncementComment $comment): array => ['id' => $comment->id, 'parent_id' => $comment->parent_id, 'is_faculty' => $comment->user?->hasRole(Role::Faculty) ?? false, 'name' => $comment->user->name ?? 'User', 'body' => $comment->body, 'created_at' => $comment->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A')])->all(),
            'reaction_counts' => $post->reactions->countBy('reaction')->all(),
        ])->all();
        $today = now()->toDateString();
        $enrollments = Enrollment::query()->with('student.user')->where('course_offering_id', $class->id)->whereIn('status', ['enrolled', 'completed'])->orderBy('student_id')->get();
        $attendance = AttendanceRecord::query()->whereIn('enrollment_id', $enrollments->pluck('id'))->whereDate('attendance_date', $today)->get()->keyBy('enrollment_id');

        return Inertia::render('faculty/class-roster', ['class' => ['id' => $class->id, 'course' => $class->course?->code.' · '.$class->course?->title, 'section' => $class->section, 'term' => $class->academicTerm?->name], 'attendanceDate' => $today, 'announcements' => $posts, 'students' => $enrollments->map(function (Enrollment $enrollment) use ($attendance): array {
            $record = $attendance->get($enrollment->id);

            return ['id' => $enrollment->id, 'student_id' => $enrollment->student_id, 'student_number' => $enrollment->student?->student_number, 'name' => $enrollment->student?->user?->name, 'grade' => $enrollment->final_grade, 'attendance_eligible' => $enrollment->status === 'enrolled', 'attendance' => $record === null ? 'present' : $record->status, 'attendance_note' => $record?->note];
        })->all()]);
    }

    public function grade(Request $request, int $offering, int $enrollment): RedirectResponse
    {
        $class = $this->assignedClass($request, $offering);
        $data = $request->validate(['final_grade' => ['required', 'string', Rule::in(['1.00', '1.25', '1.50', '1.75', '2.00', '2.25', '2.50', '2.75', '3.00', '4.00', '5.00', 'INC', 'DRP'])]]);
        $record = Enrollment::query()->where('course_offering_id', $class->id)->whereIn('status', ['enrolled', 'completed'])->findOrFail($enrollment);
        $record->update(['final_grade' => $data['final_grade'], 'grade_published_at' => null, 'grade_updated_by' => $request->user()->id, 'grade_updated_at' => now()]);
        AuditLog::record($request->user(), 'faculty.grade_updated', 'enrollment', 'Faculty updated a class grade.', ['enrollment_id' => $record->id, 'offering_id' => $class->id]);

        return back()->with('success', 'Grade saved. Students can see it after the Registrar publishes grades.');
    }

    public function announcement(Request $request, int $offering): RedirectResponse
    {
        $class = $this->assignedClass($request, $offering);
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $data = $request->validate([
            'post_type' => ['required', Rule::in(['announcement', 'lesson', 'activity'])],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:3', 'max:10000'],
            'resource_url' => ['nullable', 'url:https,http', 'max:2048'],
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $announcement = CourseAnnouncement::query()->create([
            'course_offering_id' => $class->id,
            'faculty_id' => $faculty->id,
            'post_type' => $data['post_type'],
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'resource_url' => $data['resource_url'] ?? null,
            'published_at' => now(),
        ]);
        $this->storeAnnouncementImages($announcement, $request);
        AuditLog::record($request->user(), 'faculty.subject_announcement_published', 'course_announcement', 'Faculty published an announcement to an assigned class.', ['announcement_id' => $announcement->id, 'offering_id' => $class->id]);

        $studentUsers = User::query()->whereIn('id', Enrollment::query()->join('students', 'students.id', '=', 'enrollments.student_id')->where('enrollments.course_offering_id', $class->id)->where('enrollments.status', 'enrolled')->select('students.user_id'))->get();
        foreach ($studentUsers as $studentUser) {
            $studentUser->notify(new SubjectActivityNotification([
                'title' => 'New '.$announcement->post_type.' in '.$class->course?->code,
                'message' => $request->user()->name.' posted “'.$announcement->title.'”.',
                'url' => '/student/subjects/'.$class->id,
                'activity' => 'post',
            ]));
        }

        return back()->with('success', 'Announcement published to your class.');
    }

    public function updateAnnouncement(Request $request, int $offering, int $announcement): RedirectResponse
    {
        $class = $this->assignedClass($request, $offering);
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $post = CourseAnnouncement::query()->where('course_offering_id', $class->id)->where('faculty_id', $faculty->id)->findOrFail($announcement);
        $data = $request->validate([
            'post_type' => ['required', Rule::in(['announcement', 'lesson', 'activity'])],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:3', 'max:10000'],
            'resource_url' => ['nullable', 'url:https,http', 'max:2048'],
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        if ($post->images()->count() + count($request->file('images', [])) > 5) {
            throw ValidationException::withMessages(['images' => 'An announcement can have up to five photos.']);
        }
        $before = ['title' => $post->title, 'body' => $post->body, 'post_type' => $post->post_type, 'resource_url' => $post->resource_url];
        $post->update([
            'post_type' => $data['post_type'], 'title' => trim($data['title']), 'body' => trim($data['body']),
            'resource_url' => $data['resource_url'] ?? null,
        ]);
        $this->storeAnnouncementImages($post, $request);
        AuditLog::record($request->user(), 'faculty.subject_announcement_updated', 'course_announcement', 'Faculty edited their published class post.', [
            'announcement_id' => $post->id, 'offering_id' => $class->id, 'before' => $before,
            'after' => ['title' => $post->title, 'body' => $post->body, 'post_type' => $post->post_type, 'resource_url' => $post->resource_url],
        ]);

        return back()->with('success', 'Your post has been updated.');
    }

    public function reply(Request $request, int $offering, int $comment): RedirectResponse
    {
        $class = $this->assignedClass($request, $offering);
        $parent = CourseAnnouncementComment::query()->with(['user', 'announcement'])->findOrFail($comment);
        abort_unless($parent->announcement?->course_offering_id === $class->id, 404);
        abort_unless($parent->parent_id === null && ($parent->user?->hasRole(Role::Student) ?? false), 403, 'Faculty replies must be attached to a student comment.');
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:2000']]);
        $reply = CourseAnnouncementComment::query()->create([
            'course_announcement_id' => $parent->course_announcement_id,
            'user_id' => $request->user()->id,
            'parent_id' => $parent->id,
            'body' => trim($data['body']),
        ]);
        AuditLog::record($request->user(), 'faculty.subject_comment_replied', 'course_announcement_comment', 'Faculty replied to a student comment.', [
            'comment_id' => $reply->id, 'parent_comment_id' => $parent->id, 'announcement_id' => $parent->course_announcement_id,
        ]);
        $parent->user->notify(new SubjectActivityNotification([
            'title' => 'Faculty replied to your comment',
            'message' => $request->user()->name.' replied to your question on '.$parent->announcement->title.'.',
            'url' => '/student/subjects/'.$class->id,
            'activity' => 'comment_reply',
        ]));

        return back()->with('success', 'Reply posted to the student conversation.');
    }

    private function assignedClass(Request $request, int $offering): CourseOffering
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();

        return CourseOffering::query()->where('faculty_id', $faculty->id)->findOrFail($offering);
    }

    private function storeAnnouncementImages(CourseAnnouncement $announcement, Request $request): void
    {
        $existingCount = $announcement->images()->count();
        foreach ($request->file('images', []) as $index => $file) {
            $path = $file->store('course-announcements/'.$announcement->id, 'local');
            $announcement->images()->create([
                'path' => $path,
                'alt_text' => $announcement->title,
                'position' => $existingCount + $index,
            ]);
        }
    }
}
