<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\CampusAnnouncement;
use App\Models\College;
use App\Models\Department;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampusAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_administrator_can_publish_campus_wide_notice_with_photos_for_student_portal(): void
    {
        Storage::fake('local');
        Notification::fake();
        $admin = User::factory()->create();
        $admin->syncRoles([Role::SchoolAdministrator->value]);
        $student = User::factory()->create();
        $student->syncRoles([Role::Student->value]);
        $studentRecord = Student::query()->create([
            'user_id' => $student->id, 'program_id' => $this->program(),
            'student_number' => 'CAMPUS-'.$student->id, 'year_level' => 1, 'status' => 'active',
        ]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/h4sAAAAASUVORK5CYII=');
        $start = now()->addMinutes(2);
        $end = $start->copy()->addDay();
        $this->actingAs($admin)->post('/admin/announcements', [
            'title' => 'Enrollment period', 'body' => 'Enrollment is open for all programs.', 'category' => 'Registrar',
            'starts_at' => $start->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
            'ends_at' => $end->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
            'images' => [UploadedFile::fake()->createWithContent('enrollment.png', $png)],
        ])->assertRedirect();

        $post = CampusAnnouncement::query()->with('images')->firstOrFail();
        $this->assertSame('Enrollment period', $post->title);
        $this->assertCount(1, $post->images);
        Storage::disk('local')->assertExists($post->images->first()->path);
        Notification::assertNotSentTo($student, SubjectActivityNotification::class);
        $this->actingAs($admin)->get('/admin/announcements?status=scheduled&search=enrollment')
            ->assertInertia(fn ($page) => $page->where('filters.status', 'scheduled')->has('announcements.data', 1));

        $this->travelTo($start->addMinute());
        $this->artisan('campus-announcements:notify-due')->assertSuccessful();
        Notification::assertSentTo($student, SubjectActivityNotification::class);

        $this->actingAs($student)->get('/student/announcements')->assertInertia(fn ($page) => $page
            ->has('announcements.data', 1)
            ->where('announcements.data.0.title', 'Enrollment period')
            ->where('announcements.data.0.images.0.alt', 'Enrollment period'));
        $this->get(route('campus-announcement-images.show', $post->images->first()))->assertOk();

        $this->actingAs($admin)->put('/admin/announcements/'.$post->id, [
            'title' => 'Updated enrollment period', 'body' => 'Updated details.', 'category' => 'Registrar',
            'starts_at' => $post->published_at->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
            'ends_at' => $post->expires_at->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
        ])->assertRedirect();
        $this->assertDatabaseHas('announcements', ['id' => $post->id, 'title' => 'Updated enrollment period']);
        $this->assertNotNull($studentRecord->fresh());

        $this->travelTo($end->addMinute());
        $this->actingAs($student)->get('/student/announcements')->assertInertia(fn ($page) => $page->has('announcements.data', 0));
        $this->actingAs($admin)->get('/admin/announcements?status=ended')
            ->assertInertia(fn ($page) => $page->where('announcements.data.0.status', 'ended'));
    }

    public function test_faculty_cannot_publish_campus_wide_announcements(): void
    {
        $faculty = User::factory()->create();
        $faculty->syncRoles([Role::Faculty->value]);

        $this->actingAs($faculty)->post('/admin/announcements', [
            'title' => 'Blocked', 'body' => 'Faculty should post these in assigned subjects.', 'category' => 'Campus',
            'starts_at' => now()->addHour()->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
            'ends_at' => now()->addDay()->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
        ])->assertForbidden();

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_school_administrator_can_delete_announcement_and_its_uploaded_photos(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $admin->syncRoles([Role::SchoolAdministrator->value]);
        $post = CampusAnnouncement::query()->create([
            'title' => 'Old notice',
            'body' => 'This notice should be deleted.',
            'category' => 'Campus',
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
        ]);
        $imagePath = UploadedFile::fake()->image('notice.jpg')->store('campus-announcements/'.$post->id, 'local');
        $image = $post->images()->create(['path' => $imagePath, 'alt_text' => 'Old notice', 'position' => 0]);

        $this->actingAs($admin)->delete('/admin/announcements/'.$post->id)->assertRedirect();

        $this->assertDatabaseMissing('announcements', ['id' => $post->id]);
        $this->assertDatabaseMissing('campus_announcement_images', ['id' => $image->id]);
        Storage::disk('local')->assertMissing($imagePath);
        $this->assertDatabaseHas('audit_logs', ['event' => 'campus.announcement_deleted']);
    }

    public function test_announcement_cannot_be_created_with_a_past_start_date(): void
    {
        $admin = User::factory()->create();
        $admin->syncRoles([Role::SchoolAdministrator->value]);

        $this->actingAs($admin)->from('/admin/announcements')->post('/admin/announcements', [
            'title' => 'Past notice', 'body' => 'This notice should not be accepted.', 'category' => 'Campus',
            'starts_at' => now()->subDay()->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
            'ends_at' => now()->addDay()->timezone('Asia/Manila')->format('Y-m-d\\TH:i'),
        ])->assertRedirect('/admin/announcements')->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('announcements', 0);
    }

    private function program(): int
    {
        $college = College::query()->create(['code' => 'COE', 'name' => 'College', 'status' => 'active']);
        $department = Department::query()->create(['college_id' => $college->id, 'code' => 'GEN', 'name' => 'General', 'status' => 'active']);

        return Program::query()->create(['department_id' => $department->id, 'code' => 'GEN', 'name' => 'General Studies', 'degree_type' => 'Bachelor', 'standard_duration_years' => 4, 'status' => 'active'])->id;
    }
}
