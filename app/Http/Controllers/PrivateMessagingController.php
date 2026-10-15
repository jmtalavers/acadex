<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\PrivateConversation;
use App\Models\PrivateMessage;
use App\Models\Student;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PrivateMessagingController extends Controller
{
    public function widget(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole(Role::Student) || $user->hasRole(Role::Faculty), 403);
        $isStudent = $user->hasRole(Role::Student) && Student::query()->where('user_id', $user->id)->exists();
        $student = $isStudent ? Student::query()->where('user_id', $user->id)->firstOrFail() : null;
        $faculty = ! $isStudent ? Faculty::query()->where('user_id', $user->id)->firstOrFail() : null;
        $contacts = $this->contactsFor($isStudent, $student, $faculty);
        $conversations = $this->participantQuery($user->id, $student?->id, $faculty?->id)
            ->with(['offering.course', 'student.user', 'otherStudent.user', 'faculty.user', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->withMax('messages', 'created_at')
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '<>', $user->id)])
            ->orderByDesc('messages_max_created_at')->orderByDesc('last_message_at')->orderByDesc('updated_at')->limit(25)->get();
        $selected = $request->integer('conversation') ? $conversations->firstWhere('id', $request->integer('conversation')) : $conversations->first();
        if ($selected && $request->boolean('mark_read')) {
            $this->authorizeConversation($user->id, $selected);
            $selected->messages()->whereNull('read_at')->where('sender_id', '<>', $user->id)->update(['read_at' => now()]);
            $selected->setAttribute('unread_count', 0);
            $selected->setRelation('messages', $selected->messages()->with('sender')->latest()->limit(50)->get()->reverse()->values());
        } elseif ($selected) {
            $this->authorizeConversation($user->id, $selected);
            $selected->setRelation('messages', $selected->messages()->with('sender')->latest()->limit(50)->get()->reverse()->values());
        }

        return response()->json([
            'contacts' => $contacts->all(),
            'conversations' => $conversations->map(fn (PrivateConversation $c) => $this->conversationData($c, $user->id))->all(),
            'selected' => $selected ? [...$this->conversationData($selected, $user->id), 'messages' => $selected->messages->map(fn (PrivateMessage $m) => ['id' => $m->id, 'body' => $m->body, 'sender_id' => $m->sender_id, 'sender' => $m->sender?->name, 'photo_url' => $m->sender?->profile_photo_path !== null ? route('messages.photo.show', $m->sender_id) : null, 'mine' => $m->sender_id === $user->id, 'seen' => $m->read_at !== null, 'created_at' => $m->created_at?->timezone('Asia/Manila')->format('M j, g:i A')])->all()] : null,
        ]);
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->hasRole(Role::Student) || $user->hasRole(Role::Faculty), 403);
        $isStudent = $user->hasRole(Role::Student) && Student::query()->where('user_id', $user->id)->exists();
        $student = $isStudent ? Student::query()->where('user_id', $user->id)->firstOrFail() : null;
        $faculty = ! $isStudent ? Faculty::query()->where('user_id', $user->id)->firstOrFail() : null;

        $contacts = $this->contactsFor($isStudent, $student, $faculty);

        $conversations = $this->participantQuery($user->id, $student?->id, $faculty?->id)
            ->with(['offering.course', 'student.user', 'otherStudent.user', 'faculty.user', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->withMax('messages', 'created_at')
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '<>', $user->id)])
            ->orderByDesc('messages_max_created_at')->orderByDesc('last_message_at')->orderByDesc('updated_at')->get();

        $selectedId = $request->integer('conversation');
        $selected = $selectedId ? $conversations->firstWhere('id', $selectedId) : $conversations->first();
        if ($selected) {
            $this->authorizeConversation($user->id, $selected);
            $selected->messages()->whereNull('read_at')->where('sender_id', '<>', $user->id)->update(['read_at' => now()]);
            $selected->load(['messages.sender']);
        }

        return Inertia::render('messages/index', [
            'contacts' => $contacts->all(),
            'conversations' => $conversations->map(fn (PrivateConversation $c) => $this->conversationData($c, $user->id))->all(),
            'selected' => $selected ? [...$this->conversationData($selected, $user->id), 'messages' => $selected->messages->map(fn (PrivateMessage $m) => ['id' => $m->id, 'body' => $m->body, 'sender_id' => $m->sender_id, 'sender' => $m->sender?->name, 'photo_url' => $m->sender?->profile_photo_path !== null ? route('messages.photo.show', $m->sender_id) : null, 'mine' => $m->sender_id === $user->id, 'seen' => $m->read_at !== null, 'created_at' => $m->created_at?->timezone('Asia/Manila')->format('M j, g:i A')])->all()] : null,
        ]);
    }

    public function start(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole(Role::Student) || $user->hasRole(Role::Faculty), 403);
        $student = Student::query()->where('user_id', $user->id)->first();
        if ($student !== null) {
            if ($request->filled('recipient_student_id')) {
                $data = $request->validate(['recipient_student_id' => ['required', 'integer', 'exists:students,id']]);
                $recipient = Student::query()->whereKey($data['recipient_student_id'])->where('status', 'active')->firstOrFail();
                abort_if($recipient->id === $student->id, 422, 'You cannot start a conversation with yourself.');
                $conversation = PrivateConversation::query()->firstOrCreate([
                    'student_id' => min($student->id, $recipient->id),
                    'other_student_id' => max($student->id, $recipient->id),
                ], ['course_offering_id' => null, 'faculty_id' => null]);
            } else {
                $data = $request->validate(['course_offering_id' => ['required', 'integer', 'exists:course_offerings,id']]);
                $offering = CourseOffering::query()->with('faculty')->findOrFail($data['course_offering_id']);
                abort_unless(Enrollment::query()->where('student_id', $student->id)->where('course_offering_id', $offering->id)->where('status', 'enrolled')->exists(), 403);
                abort_if($offering->faculty_id === null, 422, 'This class does not have an assigned faculty member yet.');
                $conversation = PrivateConversation::query()->firstOrCreate(['course_offering_id' => $offering->id, 'student_id' => $student->id, 'faculty_id' => $offering->faculty_id]);
            }
        } else {
            $data = $request->validate(['course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'], 'student_id' => ['nullable', 'integer', 'exists:students,id']]);
            $offering = CourseOffering::query()->with('faculty')->findOrFail($data['course_offering_id']);
            $faculty = Faculty::query()->where('user_id', $user->id)->firstOrFail();
            abort_unless($offering->faculty_id === $faculty->id, 403);
            $studentId = (int) ($data['student_id'] ?? 0);
            abort_unless(Enrollment::query()->where('student_id', $studentId)->where('course_offering_id', $offering->id)->where('status', 'enrolled')->exists(), 403);
            $conversation = PrivateConversation::query()->firstOrCreate(['course_offering_id' => $offering->id, 'student_id' => $studentId, 'faculty_id' => $faculty->id]);
        }

        return $request->expectsJson()
            ? response()->json(['conversation_id' => $conversation->id])
            : redirect()->route('messages.index', ['conversation' => $conversation->id]);
    }

    public function send(Request $request, PrivateConversation $conversation): RedirectResponse|JsonResponse
    {
        $this->authorizeConversation($request->user()->id, $conversation);
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:5000']]);
        DB::transaction(function () use ($request, $conversation, $data): void {
            $conversation->messages()->create(['sender_id' => $request->user()->id, 'body' => trim($data['body'])]);
            $conversation->update(['last_message_at' => now()]);
        });
        $conversation->loadMissing(['student.user', 'otherStudent.user', 'faculty.user', 'offering.course']);
        $senderId = $request->user()->id;
        $recipient = $conversation->other_student_id !== null
            ? ($conversation->student?->user_id === $senderId ? $conversation->otherStudent?->user : $conversation->student?->user)
            : ($conversation->student?->user_id === $senderId ? $conversation->faculty?->user : $conversation->student?->user);
        $courseCode = $conversation->offering?->course?->code;
        $recipient?->notify(new SubjectActivityNotification(['title' => 'New private message', 'message' => $request->user()->name.' sent you a message'.($courseCode ? ' about '.$courseCode : '').'.', 'url' => route('messages.index', ['conversation' => $conversation->id]), 'activity' => 'message']));

        return $request->expectsJson()
            ? response()->json(['sent' => true])
            : redirect()->route('messages.index', ['conversation' => $conversation->id]);
    }

    private function participantQuery(int $userId, ?int $studentId, ?int $facultyId)
    {
        return PrivateConversation::query()->where(function ($q) use ($studentId, $facultyId): void {
            if ($studentId !== null) {
                $q->where(fn ($participants) => $participants->where('student_id', $studentId)->orWhere('other_student_id', $studentId));
            }
            if ($facultyId !== null) {
                $studentId !== null ? $q->orWhere('faculty_id', $facultyId) : $q->where('faculty_id', $facultyId);
            }
        });
    }

    private function contactsFor(bool $isStudent, ?Student $student, ?Faculty $faculty)
    {
        if ($isStudent) {
            $facultyContacts = Enrollment::query()->with(['offering.course', 'offering.faculty.user'])
                ->where('student_id', $student->id)->where('status', 'enrolled')->get()
                ->filter(fn (Enrollment $enrollment) => $enrollment->offering?->faculty?->user !== null)
                ->map(fn (Enrollment $enrollment) => ['kind' => 'faculty', 'offering_id' => $enrollment->offering->id, 'student_id' => $student->id, 'recipient_student_id' => null, 'name' => $enrollment->offering->faculty->user->name, 'photo_url' => $enrollment->offering->faculty->user->profile_photo_path !== null ? route('messages.photo.show', $enrollment->offering->faculty->user_id) : null, 'course' => $enrollment->offering->course?->code.' · '.$enrollment->offering->course?->title, 'section' => $enrollment->offering->section]);

            $studentContacts = Student::query()->with(['user', 'program'])->where('status', 'active')->where('id', '<>', $student->id)->orderBy('id')->get()
                ->filter(fn (Student $peer) => $peer->user !== null)
                ->map(fn (Student $peer) => ['kind' => 'peer', 'offering_id' => null, 'student_id' => null, 'recipient_student_id' => $peer->id, 'name' => $peer->user->name, 'photo_url' => $peer->user->profile_photo_path !== null ? route('messages.photo.show', $peer->user_id) : null, 'course' => $peer->program?->code ?? 'Student', 'section' => 'Year '.$peer->year_level]);

            return $facultyContacts->concat($studentContacts)->values();
        }

        return CourseOffering::query()->with(['course', 'enrollments' => fn ($query) => $query->where('status', 'enrolled')->with('student.user')])->where('faculty_id', $faculty->id)->get()
            ->flatMap(fn (CourseOffering $offering) => $offering->enrollments->map(fn (Enrollment $enrollment) => ['kind' => 'student', 'offering_id' => $offering->id, 'student_id' => $enrollment->student_id, 'recipient_student_id' => null, 'name' => $enrollment->student?->user?->name, 'photo_url' => $enrollment->student?->user?->profile_photo_path !== null ? route('messages.photo.show', $enrollment->student->user_id) : null, 'course' => $offering->course?->code.' · '.$offering->course?->title, 'section' => $offering->section]))->values();
    }

    private function authorizeConversation(int $userId, PrivateConversation $conversation): void
    {
        $conversation->loadMissing(['student.user', 'otherStudent.user', 'faculty.user', 'offering']);
        $allowed = $conversation->student?->user_id === $userId || $conversation->otherStudent?->user_id === $userId || $conversation->faculty?->user_id === $userId;
        abort_unless($allowed, 403);
        if ($conversation->other_student_id !== null) {
            abort_unless($conversation->course_offering_id === null && $conversation->faculty_id === null, 403);

            return;
        }
        abort_unless($conversation->offering?->faculty_id === $conversation->faculty_id, 403, 'This faculty assignment has changed.');
        abort_unless(Enrollment::query()->where('student_id', $conversation->student_id)->where('course_offering_id', $conversation->course_offering_id)->where('status', 'enrolled')->exists(), 403);
    }

    private function conversationData(PrivateConversation $c, int $userId): array
    {
        $isPrimaryStudent = $c->student?->user_id === $userId;
        $otherUser = $c->other_student_id !== null
            ? ($isPrimaryStudent ? $c->otherStudent?->user : $c->student?->user)
            : ($isPrimaryStudent ? $c->faculty?->user : $c->student?->user);

        $lastMessage = $c->messages->first();
        $courseLabel = $c->offering?->course !== null
            ? $c->offering->course->code.' · '.$c->offering->course->title
            : 'Student chat';

        return ['id' => $c->id, 'name' => $otherUser?->name, 'photo_url' => $otherUser?->profile_photo_path !== null ? route('messages.photo.show', $otherUser->id) : null, 'course' => $courseLabel, 'section' => $c->offering?->section ?? 'Direct message', 'last_message' => $lastMessage?->body, 'last_message_at' => $lastMessage?->created_at?->timezone('Asia/Manila')->format('g:i A'), 'unread_count' => $c->unread_count ?? 0];
    }
}
