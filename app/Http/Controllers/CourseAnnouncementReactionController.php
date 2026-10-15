<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CourseAnnouncement;
use App\Models\CourseAnnouncementReaction;
use App\Models\Enrollment;
use App\Models\Student;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseAnnouncementReactionController extends Controller
{
    public function toggle(Request $request, int $announcement): RedirectResponse
    {
        $data = $request->validate(['reaction' => ['required', Rule::in(['like', 'heart', 'celebrate'])]]);
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $post = CourseAnnouncement::query()->whereNotNull('published_at')->where('published_at', '<=', now())->findOrFail($announcement);
        abort_unless(Enrollment::query()->where('student_id', $student->id)->where('course_offering_id', $post->course_offering_id)->where('status', 'enrolled')->exists(), 403);

        $reaction = CourseAnnouncementReaction::query()->where('course_announcement_id', $post->id)->where('user_id', $request->user()->id)->first();
        if ($reaction?->reaction === $data['reaction']) {
            $reaction->delete();
            AuditLog::record($request->user(), 'student.subject_reaction_removed', 'course_announcement_reaction', 'Student removed a post reaction.', ['announcement_id' => $post->id]);

            return back()->with('success', 'Reaction removed.');
        }

        CourseAnnouncementReaction::query()->updateOrCreate(
            ['course_announcement_id' => $post->id, 'user_id' => $request->user()->id],
            ['reaction' => $data['reaction']],
        );

        $post->loadMissing('offering.faculty.user');
        $facultyUser = $post->offering?->faculty?->user;
        if ($facultyUser !== null && $facultyUser->id !== $request->user()->id) {
            $facultyUser->notify(new SubjectActivityNotification([
                'title' => 'New reaction on your post',
                'message' => $request->user()->name.' reacted to “'.$post->title.'”.',
                'url' => '/faculty/classes/'.$post->course_offering_id,
                'activity' => 'reaction',
            ]));
        }
        AuditLog::record($request->user(), 'student.subject_reaction_added', 'course_announcement_reaction', 'Student reacted to a subject post.', ['announcement_id' => $post->id, 'reaction' => $data['reaction']]);

        return back()->with('success', 'Reaction saved.');
    }
}
