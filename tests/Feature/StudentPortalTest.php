<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    private function student(User $user, string $number): int
    {
        $program = DB::table('programs')->insertGetId(['code' => $number, 'name' => 'BS Information Technology']);

        return DB::table('students')->insertGetId([
            'user_id' => $user->id, 'program_id' => $program,
            'student_number' => $number, 'year_level' => 1,
        ]);
    }

    private function enrollment(int $student, string $code, ?string $published): void
    {
        $course = DB::table('courses')->insertGetId(['code' => $code, 'title' => $code, 'units' => 3]);
        $term = DB::table('academic_terms')->insertGetId(['name' => $code, 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-20']);
        $offering = DB::table('course_offerings')->insertGetId(['course_id' => $course, 'academic_term_id' => $term, 'section' => 'A']);
        DB::table('enrollments')->insert([
            'student_id' => $student, 'course_offering_id' => $offering,
            'final_grade' => '1.25', 'grade_published_at' => $published,
        ]);
    }

    public function test_portal_requires_authentication_and_verified_email(): void
    {
        foreach (['dashboard', 'student.profile', 'student.subjects', 'student.grades', 'student.announcements'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->actingAs(User::factory()->unverified()->create());
        $this->get(route('student.grades'))->assertRedirect(route('verification.notice'));
    }

    public function test_students_only_see_their_own_records_and_released_grades(): void
    {
        $user = User::factory()->create();
        $own = $this->student($user, '2026-001');
        $other = $this->student(User::factory()->create(), '2026-002');
        $this->enrollment($own, 'A-PUBLISHED', now()->subDay()->toDateTimeString());
        $this->enrollment($own, 'B-DRAFT', null);
        $this->enrollment($own, 'C-FUTURE', now()->addDay()->toDateTimeString());
        $this->enrollment($other, 'PRIVATE', now()->subDay()->toDateTimeString());

        $this->actingAs($user)->get('/student/grades?student_id='.$other)
            ->assertInertia(fn (Assert $page) => $page->component('dashboard')
                ->where('student.student_number', '2026-001')
                ->has('enrollments', 3)
                ->where('enrollments.0.grade', '1.25')
                ->where('enrollments.1.grade', null)
                ->where('enrollments.2.grade', null)
                ->missing('enrollments.0.final_grade'));
    }

    public function test_unlinked_accounts_receive_no_academic_records(): void
    {
        $student = $this->student(User::factory()->create(), '2026-001');
        $this->enrollment($student, 'PRIVATE', now()->toDateTimeString());
        $this->actingAs(User::factory()->create())->get('/student')
            ->assertInertia(fn (Assert $page) => $page->where('student', null)->has('enrollments', 0));
    }

    public function test_student_can_set_their_capybara_gender_style(): void
    {
        $user = User::factory()->create();
        $studentId = $this->student($user, '2026-003');

        $this->actingAs($user)->patch('/student/profile/gender', ['gender' => 'female'])->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $studentId, 'gender' => 'female']);
        $this->actingAs($user)->patch('/student/profile/gender', ['gender' => 'other'])->assertSessionHasErrors('gender');
    }

    public function test_announcements_exclude_drafts_scheduled_and_expired_items(): void
    {
        foreach ([
            ['Visible', now()->subDay(), null],
            ['Draft', null, null],
            ['Scheduled', now()->addDay(), null],
            ['Expired', now()->subDays(2), now()->subDay()],
        ] as [$title, $published, $expires]) {
            DB::table('announcements')->insert(['title' => $title, 'body' => 'Campus notice', 'published_at' => $published, 'expires_at' => $expires]);
        }
        $this->actingAs(User::factory()->create())->get('/student/announcements')
            ->assertInertia(fn (Assert $page) => $page->has('announcements.data', 1)->where('announcements.data.0.title', 'Visible'));
    }

    public function test_linked_student_cannot_delete_their_academic_identity(): void
    {
        $user = User::factory()->create();
        $this->student($user, '2026-001');
        $this->actingAs($user)->delete('/settings/profile', ['password' => 'password'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('students', ['user_id' => $user->id]);
    }
}
