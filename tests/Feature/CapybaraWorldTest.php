<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Events\CapybaraWorldAction;
use App\Models\AcademicTerm;
use App\Models\CapybaraXpTransaction;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Student;
use App\Models\StudentPet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CapybaraWorldTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_teacher_can_award_roster_xp_and_retries_are_idempotent(): void
    {
        [$facultyUser, $offering, $students] = $this->classroom(1);
        $payload = [
            'offering_id' => $offering->id,
            'student_ids' => [$students[0]->id],
            'activity' => 'assignment',
            'reason' => 'Completed the lab assignment with care',
            'idempotency_key' => '232ce138-c2f5-4bdb-a298-a9b1648403f6',
        ];

        $this->actingAs($facultyUser)->get('/faculty/xp-awards?offering_id='.$offering->id)
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('faculty/xp-awards')->has('roster', 1)->where('roster.0.name', $students[0]->user->name));
        $this->post('/faculty/xp-awards', $payload)->assertRedirect();
        $this->post('/faculty/xp-awards', $payload)->assertRedirect();

        $this->assertDatabaseCount('teacher_xp_awards', 1);
        $this->assertDatabaseCount('capybara_xp_transactions', 1);
        $pet = StudentPet::query()->where('student_id', $students[0]->id)->firstOrFail();
        $this->assertSame(20, $pet->total_xp);
        $this->assertSame(2, $pet->level);
        $this->assertDatabaseHas('capybara_xp_transactions', ['student_pet_id' => $pet->id, 'type' => 'award', 'xp_delta' => 20, 'level_before' => 1, 'level_after' => 2]);
    }

    public function test_award_requires_assigned_class_and_students_cannot_award_xp(): void
    {
        [$facultyUser, $offering, $students] = $this->classroom(1);
        [$otherTeacher] = $this->faculty();
        $payload = [
            'offering_id' => $offering->id,
            'student_ids' => [$students[0]->id],
            'activity' => 'participation',
            'reason' => 'Helpful discussion in class',
            'idempotency_key' => '7b8108c4-8f17-4c17-8a9d-556be0fa4c05',
        ];

        $this->actingAs($otherTeacher)->post('/faculty/xp-awards', $payload)->assertNotFound();
        $studentUser = $students[0]->user;
        $this->actingAs($studentUser)->post('/faculty/xp-awards', $payload)->assertForbidden();
        $this->assertDatabaseCount('teacher_xp_awards', 0);
        $this->assertSame(1, StudentPet::query()->where('student_id', $students[0]->id)->value('level'));

        $this->assertNotSame($facultyUser->id, $otherTeacher->id);
    }

    public function test_only_administrators_can_add_a_compensating_reversal(): void
    {
        [$facultyUser, $offering, $students] = $this->classroom(1);
        $this->actingAs($facultyUser)->post('/faculty/xp-awards', [
            'offering_id' => $offering->id,
            'student_ids' => [$students[0]->id],
            'activity' => 'assignment',
            'reason' => 'Completed the lab assignment with care',
            'idempotency_key' => 'bdf0dd59-2b78-4262-89fc-00d30c94a9bd',
        ])->assertRedirect();

        $original = CapybaraXpTransaction::query()->firstOrFail();
        $registrar = User::factory()->create();
        $registrar->assignRole(Role::Registrar);
        $this->actingAs($registrar)->post('/admin/capybara-xp/'.$original->id.'/reverse', ['reason' => 'Correcting an award entered in error'])->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole(Role::SchoolAdministrator);
        $this->actingAs($admin)->get('/admin/capybara-xp')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/capybara-xp')->has('transactions.data', 1)->where('transactions.data.0.student', $students[0]->user->name));
        $this->actingAs($admin)->post('/admin/capybara-xp/'.$original->id.'/reverse', ['reason' => 'Correcting an award entered in error'])->assertRedirect();
        $this->assertDatabaseCount('capybara_xp_transactions', 2);
        $this->assertDatabaseHas('capybara_xp_transactions', ['reverses_transaction_id' => $original->id, 'type' => 'reversal', 'xp_delta' => -20]);
        $this->assertDatabaseHas('student_pets', ['student_id' => $students[0]->id, 'total_xp' => 0, 'level' => 1]);

        $this->actingAs($admin)->post('/admin/capybara-xp/'.$original->id.'/reverse', ['reason' => 'Another attempt to reverse'])->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('capybara_xp_transactions', 2);
    }

    public function test_playground_obeys_privacy_and_only_exposes_public_avatar_fields(): void
    {
        [, , $students] = $this->classroom(2);
        $owner = $students[0];
        $viewer = $students[1];
        StudentPet::query()->where('student_id', $owner->id)->firstOrCreate([]);
        StudentPet::query()->where('student_id', $viewer->id)->firstOrCreate([]);

        $this->actingAs($owner->user)->patch('/student/capybara-world/preferences', ['is_visible' => true, 'show_display_name' => false])->assertRedirect();
        $this->actingAs($viewer->user)->get('/student/capybara-world')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('student/capybara-world')
            ->missing('avatars')
            ->missing('grades')
        );

        $this->actingAs($owner->user)->patch('/student/capybara-world/preferences', ['is_visible' => false, 'show_display_name' => false])->assertRedirect();
        $this->actingAs($viewer->user)->get('/student/capybara-world')->assertInertia(fn (Assert $page) => $page->missing('avatars'));
    }

    public function test_playground_character_style_follows_student_gender(): void
    {
        [, , $students] = $this->classroom(1);
        $students[0]->update(['gender' => 'female']);

        $this->actingAs($students[0]->user)->get('/student/capybara-world')->assertInertia(fn (Assert $page) => $page
            ->where('me.characterStyle', 'female')
        );
    }

    public function test_student_emotes_are_broadcast_without_changing_xp(): void
    {
        [, , $students] = $this->classroom(1);
        $student = $students[0];
        $pet = StudentPet::query()->where('student_id', $student->id)->firstOrFail();
        Event::fake([CapybaraWorldAction::class]);

        $this->actingAs($student->user)
            ->postJson('/student/capybara-world/actions', ['action' => 'wave', 'pet_id' => 999])
            ->assertNoContent();

        Event::assertDispatched(CapybaraWorldAction::class, fn (CapybaraWorldAction $event): bool => $event->petId === $pet->id
            && $event->action === 'wave'
            && $event->broadcastWith() === ['petId' => $pet->id, 'action' => 'wave']
        );
        $this->assertDatabaseHas('student_pets', ['id' => $pet->id, 'total_xp' => 0, 'level' => 1]);
        $this->assertDatabaseCount('capybara_xp_transactions', 0);
    }

    public function test_hidden_pets_do_not_broadcast_world_actions(): void
    {
        [, , $students] = $this->classroom(1);
        $student = $students[0];
        StudentPet::query()->where('student_id', $student->id)->update(['is_visible' => false]);
        Event::fake([CapybaraWorldAction::class]);

        $this->actingAs($student->user)
            ->postJson('/student/capybara-world/actions', ['action' => 'cheer'])
            ->assertNoContent();

        Event::assertNotDispatched(CapybaraWorldAction::class);
        $this->assertDatabaseCount('capybara_xp_transactions', 0);
    }

    public function test_only_active_student_accounts_can_subscribe_to_the_shared_world(): void
    {
        [, , $students] = $this->classroom(1);
        $payload = ['socket_id' => '1234.5678', 'channel_name' => 'presence-capybara-world'];

        $this->actingAs($students[0]->user)->get('/student/capybara-world')->assertOk();
        $this->actingAs($students[0]->user)->postJson('/broadcasting/auth', $payload)->assertOk()->assertJsonStructure(['auth', 'channel_data']);

        $studentWithoutProfile = User::factory()->create();
        $this->actingAs($studentWithoutProfile)->postJson('/broadcasting/auth', $payload)->assertForbidden();
    }

    /** @return array{User, CourseOffering, list<Student>} */
    private function classroom(int $studentCount): array
    {
        [$facultyUser, $faculty] = $this->faculty();
        $offering = $this->offering($faculty);
        $students = [];
        for ($index = 1; $index <= $studentCount; $index++) {
            $user = User::factory()->create(['name' => 'Student '.$index]);
            $user->assignRole(Role::Student);
            $programId = \DB::table('programs')->insertGetId(['code' => 'PROGRAM-'.$index, 'name' => 'Test Program']);
            $student = Student::query()->create([
                'user_id' => $user->id,
                'program_id' => $programId,
                'student_number' => 'STUDENT-'.$index,
                'year_level' => 1,
                'status' => 'active',
            ]);
            Enrollment::query()->create(['student_id' => $student->id, 'course_offering_id' => $offering->id, 'status' => 'enrolled']);
            $students[] = $student;
        }

        return [$facultyUser, $offering, $students];
    }

    /** @return array{User, Faculty} */
    private function faculty(): array
    {
        $facultyUser = User::factory()->create();
        $facultyUser->assignRole(Role::Faculty);
        $collegeId = \DB::table('colleges')->insertGetId(['code' => 'COL-'.$facultyUser->id, 'name' => 'Test College']);
        $department = Department::query()->create(['college_id' => $collegeId, 'code' => 'DEPT-'.$facultyUser->id, 'name' => 'Test Department']);
        $faculty = Faculty::query()->create(['user_id' => $facultyUser->id, 'department_id' => $department->id, 'employee_number' => 'FAC-'.$facultyUser->id, 'employment_status' => 'active']);

        return [$facultyUser, $faculty];
    }

    private function offering(Faculty $faculty): CourseOffering
    {
        $department = $faculty->department;
        $course = Course::query()->create([
            'department_id' => $department->id,
            'code' => 'COURSE-'.$faculty->id,
            'title' => 'Test Course',
            'units' => 3,
            'lecture_units' => 3,
            'laboratory_units' => 0,
            'total_units' => 3,
            'status' => 'active',
        ]);
        $term = AcademicTerm::query()->create(['name' => 'Term '.$faculty->id, 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-20', 'status' => 'active', 'is_current' => true]);

        return CourseOffering::query()->create([
            'course_id' => $course->id,
            'academic_term_id' => $term->id,
            'faculty_id' => $faculty->id,
            'section' => 'A-'.$faculty->id,
            'capacity' => 30,
            'enrollment_status' => 'open',
        ]);
    }
}
