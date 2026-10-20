<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandingController extends Controller
{
    private const DEFAULT_GALLERY_IMAGES = ['default:college-study-default.jpg', 'default:college-community-default.jpg'];

    public function edit(): Response
    {
        $branding = SchoolSetting::branding();

        return Inertia::render('admin/branding', [
            'branding' => [
                ...$branding,
                'logo_url' => $branding['logo_path'] !== null ? route('branding.logo.show') : null,
                'landing_hero_image_url' => $branding['landing_hero_image_path'] !== null ? route('branding.landing-assets.show', 'hero') : asset('images/landing/college-campus-default.jpg'),
                'landing_hero_is_custom' => $branding['landing_hero_image_path'] !== null,
                'landing_gallery_images' => $branding['landing_gallery_customized']
                    ? array_map(fn (int $index): array => ['url' => route('branding.landing-assets.show', 'gallery-'.$index), 'alt' => 'College gallery photo '.($index + 1)], array_keys($branding['landing_gallery_image_paths']))
                    : [
                        ['url' => asset('images/landing/college-study-default.jpg'), 'alt' => 'Students studying together'],
                        ['url' => asset('images/landing/college-community-default.jpg'), 'alt' => 'Students spending time in a college courtyard'],
                    ],
                'landing_gallery_is_custom' => $branding['landing_gallery_customized'],
            ],
            'version' => SchoolSetting::query()->findOrFail(1)->version,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'welcome_heading' => ['required', 'string', 'max:180'],
            'welcome_message' => ['required', 'string', 'max:2000'],
            'footer_text' => ['required', 'string', 'max:255'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'landing_hero_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1536'],
            'remove_landing_hero_image' => ['nullable', 'boolean'],
            'landing_hero_position_x' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'landing_hero_position_y' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'landing_hero_zoom' => ['sometimes', 'numeric', 'min:1', 'max:2'],
            'landing_gallery_images' => ['sometimes', 'array', 'max:4'],
            'landing_gallery_images.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'landing_gallery_remove' => ['sometimes', 'array', 'max:4'],
            'landing_gallery_remove.*' => ['integer', 'min:0', 'max:3'],
            'replace_landing_gallery' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'min:5', 'max:500'],
        ]);

        $setting = SchoolSetting::query()->findOrFail(1);
        $branding = SchoolSetting::branding();
        $oldLogo = $branding['logo_path'];
        $oldHeroImage = $branding['landing_hero_image_path'];
        $oldGalleryImages = $branding['landing_gallery_image_paths'];
        $branding = array_merge($branding, [
            'site_name' => $data['site_name'],
            'primary_color' => $data['primary_color'],
            'accent_color' => $data['accent_color'],
            'welcome_heading' => $data['welcome_heading'],
            'welcome_message' => $data['welcome_message'],
            'footer_text' => $data['footer_text'],
            'support_email' => $data['support_email'] ?? '',
        ]);

        if ($request->boolean('remove_logo')) {
            $branding['logo_path'] = null;
        } elseif ($request->hasFile('logo')) {
            $branding['logo_path'] = $request->file('logo')->store('school-branding', 'local');
        }

        if ($request->boolean('remove_landing_hero_image')) {
            $branding['landing_hero_image_path'] = null;
        } elseif ($request->hasFile('landing_hero_image')) {
            $branding['landing_hero_image_path'] = $request->file('landing_hero_image')->store('school-branding/landing', 'local');
        }
        foreach (['landing_hero_position_x', 'landing_hero_position_y', 'landing_hero_zoom'] as $cropSetting) {
            if (array_key_exists($cropSetting, $data)) {
                $branding[$cropSetting] = (float) $data[$cropSetting];
            }
        }

        $newGalleryFiles = $request->file('landing_gallery_images', []);
        $galleryRemoveIndexes = $data['landing_gallery_remove'] ?? [];
        $galleryChanged = $request->boolean('replace_landing_gallery') || $newGalleryFiles !== [] || $galleryRemoveIndexes !== [];
        if ($galleryChanged) {
            $effectiveGallery = $branding['landing_gallery_customized']
                ? $oldGalleryImages
                : self::DEFAULT_GALLERY_IMAGES;
            $removeGalleryIndexes = array_fill_keys(array_map('intval', $galleryRemoveIndexes), true);
            $galleryImages = $request->boolean('replace_landing_gallery')
                ? []
                : array_values(array_filter($effectiveGallery, fn (string $path, int $index): bool => ! isset($removeGalleryIndexes[$index]), ARRAY_FILTER_USE_BOTH));
            if (count($galleryImages) + count($newGalleryFiles) > 4) {
                throw ValidationException::withMessages(['landing_gallery_images' => 'The gallery can contain up to four photos. Remove an image or replace the current gallery before uploading more.']);
            }
            foreach ($newGalleryFiles as $file) {
                $galleryImages[] = $file->store('school-branding/landing', 'local');
            }
            $branding['landing_gallery_image_paths'] = array_values($galleryImages);
            $branding['landing_gallery_customized'] = true;
        }

        $setting->branding = $branding;
        $setting->version++;
        $setting->save();
        AuditLog::record($request->user(), 'school.branding.updated', 'school:1', ($data['reason'] ?? null) ?: 'Branding updated by '.$request->user()->name.'.', [
            'site_name' => $branding['site_name'],
            'logo_changed' => $oldLogo !== $branding['logo_path'],
            'landing_images_changed' => $oldHeroImage !== $branding['landing_hero_image_path'] || $oldGalleryImages !== $branding['landing_gallery_image_paths'],
            'primary_color' => $branding['primary_color'],
            'accent_color' => $branding['accent_color'],
        ]);

        if ($oldLogo !== null && $oldLogo !== $branding['logo_path']) {
            Storage::disk('local')->delete($oldLogo);
        }
        $newLandingPaths = array_filter([$branding['landing_hero_image_path'], ...$branding['landing_gallery_image_paths']]);
        $oldLandingPaths = array_filter([$oldHeroImage, ...$oldGalleryImages]);
        Storage::disk('local')->delete(array_values(array_diff($oldLandingPaths, $newLandingPaths)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'System branding and portal content updated.']);

        return back();
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'min:5', 'max:500']]);
        $setting = SchoolSetting::query()->findOrFail(1);
        $oldBranding = SchoolSetting::branding();
        $setting->branding = SchoolSetting::brandingDefaults();
        $setting->version++;
        $setting->save();

        AuditLog::record($request->user(), 'school.branding.reset', 'school:1', ($data['reason'] ?? null) ?: 'Default branding restored by '.$request->user()->name.'.', [
            'previous_site_name' => $oldBranding['site_name'],
            'logo_removed' => $oldBranding['logo_path'] !== null,
            'landing_images_removed' => $oldBranding['landing_hero_image_path'] !== null || $oldBranding['landing_gallery_image_paths'] !== [],
        ]);
        if ($oldBranding['logo_path'] !== null) {
            Storage::disk('local')->delete($oldBranding['logo_path']);
        }
        Storage::disk('local')->delete(array_values(array_filter([
            $oldBranding['landing_hero_image_path'],
            ...$oldBranding['landing_gallery_image_paths'],
        ])));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'System branding and portal content restored to defaults.']);

        return back();
    }

    public function logo(): StreamedResponse
    {
        $path = SchoolSetting::branding()['logo_path'];
        abort_if($path === null, 404);

        return Storage::disk('local')->response($path, 'School logo', ['Cache-Control' => 'public, max-age=300']);
    }

    public function landingAsset(string $asset): StreamedResponse|BinaryFileResponse
    {
        $branding = SchoolSetting::branding();
        $path = match ($asset) {
            'hero' => $branding['landing_hero_image_path'],
            default => preg_match('/^gallery-(\\d+)$/', $asset, $matches) === 1
                ? ($branding['landing_gallery_image_paths'][(int) $matches[1]] ?? null)
                : null,
        };
        abort_if($path === null, 404);

        if (in_array($path, self::DEFAULT_GALLERY_IMAGES, true)) {
            return response()->file(public_path('images/landing/'.substr($path, strlen('default:'))));
        }

        return Storage::disk('local')->response($path, basename($path), ['Cache-Control' => 'public, max-age=300']);
    }
}
