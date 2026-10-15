<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CampusAnnouncement;
use App\Models\CampusAnnouncementImage;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('workspace', [
            'portal' => $request->route('portal'),
            'statistics' => $request->user()->can('users.manage') ? [
                'users' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'verified' => User::query()->whereNotNull('email_verified_at')->count(),
                'roles' => count(Role::cases()),
            ] : null,
            'registrationEnabled' => $request->user()->can('settings.manage') ? SchoolSetting::registrationEnabled() : null,
            'announcements' => CampusAnnouncement::query()->with('images')->whereNotNull('published_at')->where('published_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByDesc('published_at')->limit(5)->get()->map(fn (CampusAnnouncement $post): array => [
                    'id' => $post->id, 'title' => $post->title, 'body' => $post->body, 'category' => $post->category,
                    'images' => $post->images->map(fn (CampusAnnouncementImage $image): array => ['id' => $image->id, 'url' => route('campus-announcement-images.show', $image), 'alt' => $image->alt_text ?? $post->title])->all(),
                ]),
        ]);
    }
}
