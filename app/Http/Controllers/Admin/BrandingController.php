<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandingController extends Controller
{
    public function edit(): Response
    {
        $branding = SchoolSetting::branding();

        return Inertia::render('admin/branding', [
            'branding' => [...$branding, 'logo_url' => $branding['logo_path'] !== null ? route('branding.logo.show') : null],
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
            'reason' => ['nullable', 'string', 'min:5', 'max:500'],
        ]);

        $setting = SchoolSetting::query()->findOrFail(1);
        $branding = SchoolSetting::branding();
        $oldLogo = $branding['logo_path'];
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

        $setting->branding = $branding;
        $setting->version++;
        $setting->save();
        AuditLog::record($request->user(), 'school.branding.updated', 'school:1', ($data['reason'] ?? null) ?: 'Branding updated by '.$request->user()->name.'.', [
            'site_name' => $branding['site_name'],
            'logo_changed' => $oldLogo !== $branding['logo_path'],
            'primary_color' => $branding['primary_color'],
            'accent_color' => $branding['accent_color'],
        ]);

        if ($oldLogo !== null && $oldLogo !== $branding['logo_path']) {
            Storage::disk('local')->delete($oldLogo);
        }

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
        ]);
        if ($oldBranding['logo_path'] !== null) {
            Storage::disk('local')->delete($oldBranding['logo_path']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'System branding and portal content restored to defaults.']);

        return back();
    }

    public function logo(): StreamedResponse
    {
        $path = SchoolSetting::branding()['logo_path'];
        abort_if($path === null, 404);

        return Storage::disk('local')->response($path, 'School logo', ['Cache-Control' => 'public, max-age=300']);
    }
}
