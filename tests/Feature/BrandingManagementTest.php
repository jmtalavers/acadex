<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_administrators_can_open_branding_and_cms(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::SuperAdministrator);
        $this->actingAs($superAdmin)->get('/admin/branding')->assertOk();

        $schoolAdmin = User::factory()->create();
        $schoolAdmin->assignRole(Role::SchoolAdministrator);
        $this->actingAs($schoolAdmin)->get('/admin/branding')->assertForbidden();
        $this->put('/admin/branding', [])->assertForbidden();
    }

    public function test_super_administrator_can_update_global_branding_and_public_cms_content(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::SuperAdministrator);

        $this->actingAs($superAdmin)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/admin/branding', [
                '_method' => 'put',
                'site_name' => 'Northstar College',
                'primary_color' => '#123456',
                'accent_color' => '#fedcba',
                'welcome_heading' => 'Welcome to Northstar',
                'welcome_message' => 'Your learning journey starts here.',
                'footer_text' => 'Northstar College Portal',
                'support_email' => 'help@northstar.test',
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])->assertRedirect();

        $branding = SchoolSetting::branding();
        $this->assertSame('Northstar College', $branding['site_name']);
        $this->assertSame('#123456', $branding['primary_color']);
        $this->assertSame('Welcome to Northstar', $branding['welcome_heading']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'school.branding.updated',
            'reason' => 'Branding updated by '.$superAdmin->name.'.',
        ]);
        Storage::disk('local')->assertExists($branding['logo_path']);
        $this->actingAs($superAdmin)->get(route('branding.logo.show'))->assertOk();
        $this->get('/')->assertInertia(fn ($page) => $page->where('branding.site_name', 'Northstar College')->where('branding.welcome_message', 'Your learning journey starts here.'));
    }

    public function test_super_administrator_can_restore_defaults_and_remove_uploaded_logo(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('old-logo.png')->store('school-branding', 'local');
        $setting = SchoolSetting::query()->findOrFail(1);
        $setting->branding = [...SchoolSetting::brandingDefaults(), 'site_name' => 'Custom campus', 'logo_path' => $path];
        $setting->save();

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::SuperAdministrator);
        $this->actingAs($superAdmin)->withSession(['auth.password_confirmed_at' => time()])
            ->put('/admin/branding/reset', ['reason' => 'Restore the original portal branding'])
            ->assertRedirect();

        $this->assertSame(SchoolSetting::brandingDefaults(), SchoolSetting::branding());
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['event' => 'school.branding.reset', 'reason' => 'Restore the original portal branding']);
    }
}
