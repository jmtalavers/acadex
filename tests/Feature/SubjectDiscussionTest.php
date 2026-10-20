<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\CourseOffering;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\PrivateMessage;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubjectDiscussionTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_teacher_can_post_and_enrolled_student_can_comment(): void
    {
        [$student, $faculty, $offering] = $this->fixture();
        $this->actingAs($faculty->user)->post("/faculty/classes/{$offering->id}/announcements", [
            'post_type' => 'activity',
            'title' => 'Quiz schedule', 'body' => 'Our quiz will be on Friday. Please review chapters one and two.',
            'resource_url' => 'https://example.edu/quiz-guide',
        ])->assertRedirect();

        $announcement = CourseAnnouncement::query()->firstOrFail();
        $this->assertDatabaseHas('course_announcements', ['id' => $announcement->id, 'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id, 'post_type' => 'activity', 'resource_url' => 'https://example.edu/quiz-guide']);

        $studentNotification = $student->user->notifications()->firstOrFail();
        $this->actingAs($student->user)->post('/notifications/'.$studentNotification->id.'/read')->assertRedirect("/student/subjects/{$offering->id}");
        $this->assertNotNull($studentNotification->fresh()?->read_at);

        $this->actingAs($student->user)->get("/student/subjects/{$offering->id}")
            ->assertOk()->assertInertia(fn ($page) => $page->component('student/subject-detail')->where('announcements.0.title', 'Quiz schedule')->where('announcements.0.post_type', 'activity')->where('announcements.0.resource_url', 'https://example.edu/quiz-guide')->has('announcements.0.comments', 0));
        $this->post("/student/announcements/{$announcement->id}/comments", ['body' => 'Is the quiz during our regular class time?'])->assertRedirect();
        $this->assertDatabaseHas('course_announcement_comments', ['course_announcement_id' => $announcement->id, 'user_id' => $student->user_id, 'body' => 'Is the quiz during our regular class time?']);
        $this->get("/student/subjects/{$offering->id}")->assertInertia(fn ($page) => $page->where('announcements.0.comments.0.body', 'Is the quiz during our regular class time?'));
        $this->post("/student/announcements/{$announcement->id}/reaction", ['reaction' => 'heart'])->assertRedirect();
        $this->assertDatabaseHas('course_announcement_reactions', ['course_announcement_id' => $announcement->id, 'user_id' => $student->user_id, 'reaction' => 'heart']);
        $this->actingAs($faculty->user)->get("/faculty/classes/{$offering->id}")->assertInertia(fn ($page) => $page->where('announcements.0.title', 'Quiz schedule')->where('announcements.0.comments.0.body', 'Is the quiz during our regular class time?')->where('announcements.0.reaction_counts.heart', 1));
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $faculty->user_id]);
    }

    public function test_other_students_cannot_view_or_comment_on_a_subject_discussion(): void
    {
        [$student, , $offering] = $this->fixture();
        $announcement = CourseAnnouncement::query()->create(['course_offering_id' => $offering->id, 'faculty_id' => Faculty::query()->firstOrFail()->id, 'title' => 'Class update', 'body' => 'Please read this update.', 'published_at' => now()]);
        $outsider = User::factory()->create();
        $outsider->assignRole(Role::Student);
        Student::query()->create(['user_id' => $outsider->id, 'program_id' => $student->program_id, 'student_number' => 'OUT-'.$outsider->id, 'year_level' => 1, 'status' => 'active']);

        $this->actingAs($outsider)->get("/student/subjects/{$offering->id}")->assertNotFound();
        $this->post("/student/announcements/{$announcement->id}/comments", ['body' => 'I can see this?'])->assertForbidden();
        $this->assertDatabaseMissing('course_announcement_comments', ['user_id' => $outsider->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_faculty_can_reply_to_student_comment_and_edit_their_own_post(): void
    {
        [$student, $faculty, $offering] = $this->fixture();
        $post = CourseAnnouncement::query()->create([
            'course_offering_id' => $offering->id, 'faculty_id' => $faculty->id,
            'title' => 'Original title', 'body' => 'Original announcement body.', 'published_at' => now()->subMinute(),
        ]);
        $this->actingAs($student->user)->post("/student/announcements/{$post->id}/comments", ['body' => 'Can you clarify this?'])->assertRedirect();
        $comment = $post->comments()->firstOrFail();

        $this->actingAs($faculty->user)->post("/faculty/classes/{$offering->id}/comments/{$comment->id}/reply", ['body' => 'Yes, please see the updated details.'])->assertRedirect();
        $reply = $comment->replies()->firstOrFail();
        $this->assertSame($faculty->user_id, $reply->user_id);
        $this->assertSame($comment->id, $reply->parent_id);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $student->user_id]);
        $this->actingAs($student->user)->get("/student/subjects/{$offering->id}")->assertInertia(fn ($page) => $page
            ->where('announcements.0.comments.0.body', 'Can you clarify this?')
            ->where('announcements.0.comments.1.parent_id', $comment->id)
            ->where('announcements.0.comments.1.is_faculty', true));

        $this->actingAs($faculty->user)->put("/faculty/classes/{$offering->id}/announcements/{$post->id}", [
            'post_type' => 'announcement', 'title' => 'Corrected title', 'body' => 'Corrected announcement details.', 'resource_url' => null,
        ])->assertRedirect();
        $this->assertDatabaseHas('course_announcements', ['id' => $post->id, 'title' => 'Corrected title', 'body' => 'Corrected announcement details.']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'faculty.subject_announcement_updated', 'subject' => 'course_announcement']);

        $otherUser = User::factory()->create();
        $otherUser->assignRole(Role::Faculty);
        $otherFaculty = Faculty::query()->create(['user_id' => $otherUser->id, 'department_id' => $faculty->department_id, 'employee_number' => 'FAC-OTHER-'.$otherUser->id, 'employment_status' => 'active']);
        $offering->update(['faculty_id' => $otherFaculty->id]);
        $this->actingAs($otherUser)->put("/faculty/classes/{$offering->id}/announcements/{$post->id}", [
            'post_type' => 'announcement', 'title' => 'Unauthorized edit', 'body' => 'Should not change this post.',
        ])->assertNotFound();
    }

    public function test_private_chat_json_send_returns_success_after_saving_message(): void
    {
        Storage::fake('local');
        [$student, $faculty, $offering] = $this->fixture();
        $photo = UploadedFile::fake()->image('student.jpg')->store('profile-photos', 'local');
        $student->user->forceFill(['profile_photo_path' => $photo])->save();
        $start = $this->actingAs($student->user)->postJson('/messages', ['course_offering_id' => $offering->id])->assertOk();
        $conversationId = $start->json('conversation_id');

        $this->postJson("/messages/{$conversationId}", ['body' => 'Hello, teacher.'])
            ->assertOk()
            ->assertExactJson(['sent' => true]);

        $this->assertDatabaseHas('private_messages', [
            'private_conversation_id' => $conversationId,
            'sender_id' => $student->user_id,
            'body' => 'Hello, teacher.',
        ]);
        $this->assertInstanceOf(PrivateMessage::class, PrivateMessage::query()->where('private_conversation_id', $conversationId)->firstOrFail());
        $this->actingAs($faculty->user)->get(route('messages.photo.show', $student->user_id))->assertOk();
        $this->getJson("/messages/widget?conversation={$conversationId}&mark_read=1")
            ->assertOk()
            ->assertJsonPath('conversations.0.last_message', 'Hello, teacher.')
            ->assertJsonPath('selected.messages.0.body', 'Hello, teacher.');
        $message = PrivateMessage::query()->where('private_conversation_id', $conversationId)->firstOrFail();
        $this->assertNotNull($message->fresh()?->read_at);
        $this->actingAs($student->user)->get("/messages/widget?conversation={$conversationId}")->assertJsonPath('selected.messages.0.seen', true);

        $outsider = User::factory()->create();
        $outsider->assignRole(Role::Student);
        $this->actingAs($outsider)->get(route('messages.photo.show', $student->user_id))->assertForbidden();
    }

    public function test_students_can_message_another_student_privately(): void
    {
        [$student] = $this->fixture();
        $peerUser = User::factory()->create();
        $peerUser->assignRole(Role::Student);
        $peer = Student::query()->create(['user_id' => $peerUser->id, 'program_id' => $student->program_id, 'student_number' => 'STU-PEER-'.$peerUser->id, 'year_level' => 1, 'status' => 'active']);

        $this->actingAs($student->user)->getJson('/messages/widget')
            ->assertOk()
            ->assertJsonPath('contacts.0.kind', 'faculty')
            ->assertJsonPath('contacts.1.kind', 'peer')
            ->assertJsonPath('contacts.1.recipient_student_id', $peer->id);

        $conversationId = $this->postJson('/messages', ['recipient_student_id' => $peer->id])
            ->assertOk()
            ->json('conversation_id');

        $this->postJson("/messages/{$conversationId}", ['body' => 'Hi, classmate!'])->assertExactJson(['sent' => true]);
        $this->assertDatabaseHas('private_conversations', [
            'id' => $conversationId,
            'course_offering_id' => null,
            'faculty_id' => null,
            'other_student_id' => max($student->id, $peer->id),
        ]);

        $this->actingAs($peerUser)->getJson("/messages/widget?conversation={$conversationId}&mark_read=1")
            ->assertOk()
            ->assertJsonPath('selected.name', $student->user->name)
            ->assertJsonPath('selected.messages.0.body', 'Hi, classmate!');

        $outsider = User::factory()->create();
        $outsider->assignRole(Role::Student);
        Student::query()->create(['user_id' => $outsider->id, 'program_id' => $student->program_id, 'student_number' => 'STU-OTHER-'.$outsider->id, 'year_level' => 1, 'status' => 'active']);
        $this->actingAs($outsider)->getJson("/messages/widget?conversation={$conversationId}")->assertJsonPath('selected', null);
    }

    public function test_students_can_see_enrolled_classmates_and_their_uploaded_profile_photos(): void
    {
        Storage::fake('local');
        [$student, , $offering] = $this->fixture();
        $classmateUser = User::factory()->create();
        $classmateUser->assignRole(Role::Student);
        $classmate = Student::query()->create(['user_id' => $classmateUser->id, 'program_id' => $student->program_id, 'student_number' => 'STU-CLASSMATE-'.$classmateUser->id, 'year_level' => 1, 'status' => 'active']);
        $otherSection = CourseOffering::query()->create(['course_id' => $offering->course_id, 'academic_term_id' => $offering->academic_term_id, 'faculty_id' => $offering->faculty_id, 'section' => 'BSIT-1B', 'capacity' => 30, 'enrollment_status' => 'open']);
        Enrollment::query()->create(['student_id' => $classmate->id, 'course_offering_id' => $otherSection->id, 'status' => 'enrolled']);
        $sameSectionUser = User::factory()->create();
        $sameSectionUser->assignRole(Role::Student);
        $sameSection = Student::query()->create(['user_id' => $sameSectionUser->id, 'program_id' => $student->program_id, 'student_number' => 'STU-SAME-'.$sameSectionUser->id, 'year_level' => 1, 'status' => 'active']);
        Enrollment::query()->create(['student_id' => $sameSection->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);

        $this->actingAs($classmateUser)->post('/settings/profile/photo', ['profile_photo' => UploadedFile::fake()->image('classmate.jpg')])->assertRedirect();
        $this->actingAs($student->user)->get('/student/classmates')->assertInertia(fn ($page) => $page
            ->component('student/classmates')
            ->where('classes.0.classmates.0.name', $classmateUser->name)
            ->where('classes.0.classmates.0.section', 'BSIT-1B')
            ->where('classes.0.classmates.0.photo_url', route('student.classmates.photo', $classmate->id))
            ->where('sections.0.name', 'BSIT-1A')
            ->where('sections.0.classmates.0.name', $sameSectionUser->name));
        $this->get(route('student.classmates.photo', $classmate->id))->assertOk();

        $outsider = User::factory()->create();
        $outsider->assignRole(Role::Student);
        Student::query()->create(['user_id' => $outsider->id, 'program_id' => $student->program_id, 'student_number' => 'STU-OUT-'.$outsider->id, 'year_level' => 1, 'status' => 'active']);
        $this->actingAs($outsider)->get(route('student.classmates.photo', $classmate->id))->assertForbidden();
    }

    public function test_registrar_can_assign_an_irregular_student_subjects_in_different_sections(): void
    {
        [$student, $faculty, $offering] = $this->fixture();
        $year = AcademicYear::query()->create(['name' => '2026-2027', 'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonths(5)->toDateString(), 'status' => 'active']);
        $offering->academicTerm()->update(['academic_year_id' => $year->id]);
        $curriculum = Curriculum::query()->create(['program_id' => $student->program_id, 'academic_year_id' => $year->id, 'code' => 'BSIT-2026', 'name' => 'BSIT Curriculum', 'version' => 1, 'status' => 'published']);
        CurriculumCourse::query()->create(['curriculum_id' => $curriculum->id, 'course_id' => $offering->course_id, 'recommended_year_level' => 1, 'recommended_semester' => 'First Semester', 'classification' => 'required']);
        $otherCourse = Course::query()->create(['code' => 'IT102', 'title' => 'Programming Fundamentals', 'units' => 3, 'lecture_units' => 3, 'laboratory_units' => 0, 'total_units' => 3, 'lecture_hours' => 3, 'laboratory_hours' => 0, 'status' => 'active']);
        CurriculumCourse::query()->create(['curriculum_id' => $curriculum->id, 'course_id' => $otherCourse->id, 'recommended_year_level' => 1, 'recommended_semester' => 'First Semester', 'classification' => 'required']);
        $student->update(['curriculum_id' => $curriculum->id]);
        $otherOffering = CourseOffering::query()->create(['course_id' => $otherCourse->id, 'academic_term_id' => $offering->academic_term_id, 'faculty_id' => $faculty->id, 'section' => 'BSIT-1B', 'capacity' => 30, 'enrollment_status' => 'open']);
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);

        $this->actingAs($registrar)->post("/admin/academic/students/{$student->id}/subjects", ['offering_ids' => [$otherOffering->id]])->assertRedirect();
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'course_offering_id' => $otherOffering->id, 'status' => 'enrolled']);
    }

    public function test_assigned_faculty_can_upload_announcement_photos_and_only_class_members_can_view_them(): void
    {
        Storage::fake('local');
        [$student, $faculty, $offering] = $this->fixture();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/h4sAAAAASUVORK5CYII=');

        $this->actingAs($faculty->user)->post("/faculty/classes/{$offering->id}/announcements", [
            'post_type' => 'announcement', 'title' => 'Lab photos', 'body' => 'Review these pictures before our lab.',
            'images' => [UploadedFile::fake()->createWithContent('lab.png', $png)],
        ])->assertRedirect();

        $post = CourseAnnouncement::query()->with('images')->firstOrFail();
        $this->assertCount(1, $post->images);
        Storage::disk('local')->assertExists($post->images->first()->path);
        $url = route('course-announcement-images.show', $post->images->first());
        $this->actingAs($student->user)->get($url)->assertOk();
        $this->actingAs($faculty->user)->get($url)->assertOk();

        $outsider = User::factory()->create();
        $outsider->assignRole(Role::Student);
        Student::query()->create(['user_id' => $outsider->id, 'program_id' => $student->program_id, 'student_number' => 'OUT-PHOTO-'.$outsider->id, 'year_level' => 1, 'status' => 'active']);
        $this->actingAs($outsider)->get($url)->assertForbidden();

        $this->actingAs($student->user)->get("/student/subjects/{$offering->id}")
            ->assertInertia(fn ($page) => $page->where('announcements.0.images.0.alt', 'Lab photos')->where('announcements.0.images.0.url', $url));
    }

    /** @return array{Student, Faculty, CourseOffering} */
    private function fixture(): array
    {
        $college = College::query()->create(['code' => 'CCIS', 'name' => 'Computing', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'IT', 'name' => 'IT', 'status' => 'active']);
        $program = Program::query()->create(['department_id' => $department->id, 'code' => 'BSIT', 'name' => 'BSIT', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active']);
        $studentUser = User::factory()->create();
        $studentUser->assignRole(Role::Student);
        $student = Student::query()->create(['user_id' => $studentUser->id, 'program_id' => $program->id, 'student_number' => 'STU-'.$studentUser->id, 'year_level' => 1, 'status' => 'active']);
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => $department->id, 'employee_number' => 'FAC-'.$facultyUser->id, 'employment_status' => 'active']);
        $term = AcademicTerm::query()->create(['name' => 'First Semester', 'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonths(3)->toDateString(), 'status' => 'active', 'is_current' => true]);
        $course = Course::query()->create(['code' => 'IT101', 'title' => 'Introduction', 'units' => 3, 'lecture_units' => 2, 'laboratory_units' => 1, 'total_units' => 3, 'lecture_hours' => 2, 'laboratory_hours' => 3, 'status' => 'active']);
        $offering = CourseOffering::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'faculty_id' => $faculty->id, 'section' => 'BSIT-1A', 'capacity' => 30, 'enrollment_status' => 'open']);
        Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);

        return [$student, $faculty, $offering];
    }
}
