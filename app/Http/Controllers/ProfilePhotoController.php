<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\PrivateConversation;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilePhotoController extends Controller
{
    public function showSelf(Request $request): StreamedResponse
    {
        $path = $request->user()->profile_photo_path;
        abort_if($path === null, 404);

        return Storage::disk('local')->response($path, 'Profile photo', ['Cache-Control' => 'private, max-age=300']);
    }

    public function showClassmate(Request $request, Student $student): StreamedResponse
    {
        $viewer = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $sharesSubjectThisTerm = DB::table('enrollments as viewer_enrollments')
            ->join('course_offerings as viewer_offerings', 'viewer_offerings.id', '=', 'viewer_enrollments.course_offering_id')
            ->where('viewer_enrollments.student_id', $viewer->id)
            ->where('viewer_enrollments.status', 'enrolled')
            ->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('enrollments as classmate_enrollments')
                ->join('course_offerings as classmate_offerings', 'classmate_offerings.id', '=', 'classmate_enrollments.course_offering_id')
                ->where('classmate_enrollments.student_id', $student->id)
                ->where('classmate_enrollments.status', 'enrolled')
                ->whereColumn('viewer_offerings.course_id', 'classmate_offerings.course_id')
                ->whereColumn('viewer_offerings.academic_term_id', 'classmate_offerings.academic_term_id'))
            ->exists();
        abort_unless($viewer->id === $student->id || $sharesSubjectThisTerm, 403);
        $path = $student->user?->profile_photo_path;
        abort_if($path === null, 404);

        return Storage::disk('local')->response($path, 'Classmate profile photo', ['Cache-Control' => 'private, max-age=300']);
    }

    public function showConversationParticipant(Request $request, User $user): StreamedResponse
    {
        $viewerId = $request->user()->id;
        $viewerStudent = Student::query()->where('user_id', $viewerId)->where('status', 'active')->first();
        $targetStudent = Student::query()->where('user_id', $user->id)->where('status', 'active')->first();
        $studentDirectoryAccess = $request->user()->hasRole(Role::Student) && $viewerStudent !== null && $targetStudent !== null;
        $isParticipant = $viewerId === $user->id || $studentDirectoryAccess || PrivateConversation::query()
            ->where(function ($query) use ($viewerId, $user): void {
                $query->where(fn ($pair) => $pair->whereHas('student', fn ($students) => $students->where('user_id', $viewerId))->whereHas('otherStudent', fn ($students) => $students->where('user_id', $user->id)))
                    ->orWhere(fn ($pair) => $pair->whereHas('student', fn ($students) => $students->where('user_id', $user->id))->whereHas('otherStudent', fn ($students) => $students->where('user_id', $viewerId)))
                    ->orWhere(fn ($pair) => $pair->whereHas('student', fn ($students) => $students->where('user_id', $viewerId))->whereHas('faculty', fn ($faculty) => $faculty->where('user_id', $user->id)))
                    ->orWhere(fn ($pair) => $pair->whereHas('student', fn ($students) => $students->where('user_id', $user->id))->whereHas('faculty', fn ($faculty) => $faculty->where('user_id', $viewerId)));
            })
            ->exists();
        abort_unless($isParticipant, 403);
        abort_if($user->profile_photo_path === null, 404);

        return Storage::disk('local')->response($user->profile_photo_path, 'Conversation participant photo', ['Cache-Control' => 'private, max-age=300']);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Student) || $request->user()->hasRole(Role::Faculty), 403);
        $data = $request->validate(['profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $user = $request->user();
        $oldPath = $user->profile_photo_path;
        /** @var UploadedFile $photo */
        $photo = $data['profile_photo'];
        $path = $photo->store('profile-photos', 'local');
        $user->forceFill(['profile_photo_path' => $path])->save();
        if ($oldPath !== null) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Profile photo updated.');
    }
}
