<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $roles = array_values(array_filter(Role::cases(), fn (Role $role): bool => $user?->hasRole($role) ?? false));
        $branding = SchoolSetting::branding();

        return [
            ...parent::share($request),
            'name' => $branding['site_name'],
            'branding' => [...$branding, 'logo_url' => $branding['logo_path'] !== null ? route('branding.logo.show') : null],
            'auth' => [
                'user' => array_merge($user?->only(['id', 'name', 'email', 'email_verified_at', 'created_at', 'updated_at']) ?? [], ['avatar' => $user?->profile_photo_path !== null ? route('profile.photo.show') : null, 'must_change_password' => $user?->must_change_password ?? false]),
                'roles' => array_map(fn (Role $role): array => ['value' => $role->value, 'label' => $role->label(), 'home' => $role->home()], $roles),
                'permissions' => $user?->permissionNames() ?? [],
                'mfaEnabled' => $user?->two_factor_confirmed_at !== null,
            ],
            'notifications' => fn (): array => $user?->notifications()->latest()->limit(10)->get()->map(fn ($notification): array => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? $branding['site_name'].' update',
                'message' => $notification->data['message'] ?? '',
                'href' => $notification->data['url'] ?? '/dashboard',
                'read' => $notification->read_at !== null,
            ])->all() ?? [],
            'unreadNotificationCount' => fn (): int => $user?->unreadNotifications()->count() ?? 0,
            'registrationEnabled' => fn (): bool => SchoolSetting::registrationEnabled(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
