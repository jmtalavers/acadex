<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CourseAnnouncement;
use App\Models\CourseAnnouncementComment;
use App\Models\Enrollment;
use App\Models\Student;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class StudentSubjectController extends Controller
{
    public function show(Request $request, int $offering): Response
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $enrollment = Enrollment::query()->with(['offering.course', 'offering.academicTerm', 'offering.faculty.user'])
            ->where('student_id', $student->id)->where('course_offering_id', $offering)->where('status', 'enrolled')->firstOrFail();
        $class = $enrollment->offering;
        abort_if($class === null, 404);
        $attendanceRecords = AttendanceRecord::query()->with(['correctionRequests' => fn ($query) => $query->latest()])->where('enrollment_id', $enrollment->id)->orderByDesc('attendance_date')->get();

        $announcements = CourseAnnouncement::query()->with(['faculty.user', 'comments.user', 'reactions', 'images'])
            ->where('course_offering_id', $class->id)->whereNotNull('published_at')->where('published_at', '<=', now())
            ->orderByDesc('published_at')->orderByDesc('id')->get()->map(fn (CourseAnnouncement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'post_type' => $announcement->post_type,
                'resource_url' => $announcement->resource_url,
                'images' => $announcement->images->map(fn ($image): array => ['id' => $image->id, 'url' => route('course-announcement-images.show', $image), 'alt' => $image->alt_text ?? $announcement->title])->all(),
                'published_at' => $announcement->published_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                'teacher' => $announcement->faculty?->user->name ?? 'Faculty',
                'reaction_counts' => $announcement->reactions->countBy('reaction')->all(),
                'my_reaction' => $announcement->reactions->firstWhere('user_id', $request->user()->id)?->reaction,
                'comments' => $announcement->comments->map(fn (CourseAnnouncementComment $comment): array => [
                    'id' => $comment->id,
                    'parent_id' => $comment->parent_id,
                    'is_faculty' => $comment->user?->hasRole(Role::Faculty) ?? false,
                    'name' => $comment->user->name ?? 'User',
                    'body' => $comment->body,
                    'created_at' => $comment->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                    'own' => $comment->user_id === $request->user()->id,
                ])->all(),
            ])->all();

        return Inertia::render('student/subject-detail', [
            'subject' => [
                'offering_id' => $class->id,
                'code' => $class->course?->code,
                'title' => $class->course?->title,
                'section' => $class->section,
                'term' => $class->academicTerm?->name,
                'teacher' => $class->faculty?->user->name ?? $class->instructor ?? 'To be assigned',
                'schedule' => $class->schedule,
                'room' => $class->room,
            ],
            'announcements' => $announcements,
            'attendance' => [
                'total' => $attendanceRecords->count(),
                'present' => $attendanceRecords->where('status', 'present')->count(),
                'absent' => $attendanceRecords->where('status', 'absent')->count(),
                'late' => $attendanceRecords->where('status', 'late')->count(),
                'excused' => $attendanceRecords->where('status', 'excused')->count(),
                'records' => $attendanceRecords->take(20)->map(fn (AttendanceRecord $record): array => [
                    'id' => $record->id,
                    'date' => Carbon::parse($record->attendance_date)->format('M j, Y'),
                    'status' => $record->status,
                    'note' => $record->note,
                    'correctionRequest' => ($correction = $record->correctionRequests->first()) ? [
                        'id' => $correction->id,
                        'status' => $correction->status,
                        'requestedStatus' => $correction->requested_status,
                        'reason' => $correction->reason,
                        'reviewNote' => $correction->review_note,
                    ] : null,
                ])->values()->all(),
            ],
        ]);
    }

    public function comment(Request $request, int $announcement): RedirectResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:2000']]);
        $post = CourseAnnouncement::query()->whereNotNull('published_at')->where('published_at', '<=', now())->findOrFail($announcement);
        $enrolled = Enrollment::query()->where('student_id', $student->id)->where('course_offering_id', $post->course_offering_id)->where('status', 'enrolled')->exists();
        abort_unless($enrolled, 403);

        $comment = CourseAnnouncementComment::query()->create([
            'course_announcement_id' => $post->id,
            'user_id' => $request->user()->id,
            'body' => trim($data['body']),
        ]);
        AuditLog::record($request->user(), 'student.subject_comment_added', 'course_announcement_comment', 'Student commented on a subject announcement.', ['comment_id' => $comment->id, 'announcement_id' => $post->id]);

        $post->loadMissing('offering.faculty.user');
        $facultyUser = $post->offering?->faculty?->user;
        if ($facultyUser !== null && $facultyUser->id !== $request->user()->id) {
            $facultyUser->notify(new SubjectActivityNotification([
                'title' => 'New comment on your post',
                'message' => $request->user()->name.' commented on “'.$post->title.'”.',
                'url' => '/faculty/classes/'.$post->course_offering_id,
                'activity' => 'comment',
            ]));
        }

        return back()->with('success', 'Comment posted.');
    }

    public function deleteComment(Request $request, int $comment): RedirectResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $record = CourseAnnouncementComment::query()->where('user_id', $request->user()->id)->findOrFail($comment);
        $post = $record->announcement;
        $enrolled = $post !== null && Enrollment::query()->where('student_id', $student->id)->where('course_offering_id', $post->course_offering_id)->where('status', 'enrolled')->exists();
        abort_unless($enrolled, 403);
        $record->delete();
        AuditLog::record($request->user(), 'student.subject_comment_deleted', 'course_announcement_comment', 'Student deleted their own subject comment.', ['comment_id' => $comment]);

        return back()->with('success', 'Your comment was deleted.');
    }
}
