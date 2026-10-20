<?php

namespace Tests\Feature;

use App\Models\CampusAnnouncement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WelcomeAnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_only_current_campus_announcements(): void
    {
        CampusAnnouncement::query()->create([
            'title' => 'Enrollment update',
            'body' => 'Enrollment opens on Monday.',
            'category' => 'Registrar',
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
        ]);
        CampusAnnouncement::query()->create([
            'title' => 'Scheduled notice',
            'body' => 'This notice is not public yet.',
            'category' => 'Campus',
            'published_at' => now()->addDay(),
            'expires_at' => now()->addDays(2),
        ]);
        CampusAnnouncement::query()->create([
            'title' => 'Expired notice',
            'body' => 'This notice has ended.',
            'category' => 'Campus',
            'published_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
        ]);

        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('announcements', 1)
            ->has('landing.gallery_images', 2)
            ->where('landing.hero_image_url', asset('images/landing/college-campus-default.jpg'))
            ->where('announcements.0.title', 'Enrollment update')
            ->where('announcements.0.category', 'Registrar')
            ->where('announcements.0.body', 'Enrollment opens on Monday.')
        );
    }
}
