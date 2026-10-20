<?php

namespace App\Http\Controllers;

use App\Models\CampusAnnouncement;
use App\Models\CampusAnnouncementImage;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $branding = SchoolSetting::branding();
        $galleryImages = $branding['landing_gallery_customized']
            ? array_map(fn (int $index): array => [
                'url' => route('branding.landing-assets.show', 'gallery-'.$index),
                'alt' => 'Students and college life',
            ], array_keys($branding['landing_gallery_image_paths']))
            : [
                ['url' => asset('images/landing/college-study-default.jpg'), 'alt' => 'Students studying together in a college commons'],
                ['url' => asset('images/landing/college-community-default.jpg'), 'alt' => 'Students talking in a landscaped college courtyard'],
            ];

        $announcements = CampusAnnouncement::query()
            ->with('images')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (CampusAnnouncement $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'body' => $post->body,
                'category' => $post->category,
                'published_at' => $post->published_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
                'images' => $post->images->map(fn (CampusAnnouncementImage $image): array => [
                    'id' => $image->id,
                    'url' => route('campus-announcement-images.show', $image),
                    'alt' => $image->alt_text ?? $post->title,
                ])->all(),
            ])->all();

        return Inertia::render('welcome', [
            'announcements' => $announcements,
            'landing' => [
                'hero_image_url' => $branding['landing_hero_image_path'] !== null
                    ? route('branding.landing-assets.show', 'hero')
                    : asset('images/landing/college-campus-default.jpg'),
                'gallery_images' => $galleryImages,
            ],
        ]);
    }
}
