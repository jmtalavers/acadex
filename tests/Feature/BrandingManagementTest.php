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
                'landing_hero_image' => UploadedFile::fake()->image('hero.jpg'),
                'landing_hero_position_x' => 68,
                'landing_hero_position_y' => 34,
                'landing_hero_zoom' => 1.35,
                'replace_landing_gallery' => true,
                'landing_gallery_images' => [
                    UploadedFile::fake()->image('study.png'),
                    UploadedFile::fake()->image('community.png'),
                ],
            ])->assertRedirect();

        $branding = SchoolSetting::branding();
        $this->assertSame('Northstar College', $branding['site_name']);
        $this->assertSame('#123456', $branding['primary_color']);
        $this->assertSame('Welcome to Northstar', $branding['welcome_heading']);
        $this->assertEquals(68, $branding['landing_hero_position_x']);
        $this->assertEquals(34, $branding['landing_hero_position_y']);
        $this->assertEquals(1.35, $branding['landing_hero_zoom']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'school.branding.updated',
            'reason' => 'Branding updated by '.$superAdmin->name.'.',
        ]);
        Storage::disk('local')->assertExists($branding['logo_path']);
        Storage::disk('local')->assertExists($branding['landing_hero_image_path']);
        $this->assertCount(2, $branding['landing_gallery_image_paths']);
        foreach ($branding['landing_gallery_image_paths'] as $path) {
            Storage::disk('local')->assertExists($path);
        }
        $this->actingAs($superAdmin)->get('/admin/branding')->assertInertia(fn ($page) => $page
            ->where('branding.landing_hero_is_custom', true)
            ->where('branding.landing_gallery_is_custom', true)
            ->has('branding.landing_gallery_images', 2)
        );
        $this->actingAs($superAdmin)->get(route('branding.logo.show'))->assertOk();
        $this->get(route('branding.landing-assets.show', 'hero'))->assertOk();
        $this->get(route('branding.landing-assets.show', 'gallery-0'))->assertOk();
        $this->get('/')->assertInertia(fn ($page) => $page->where('branding.site_name', 'Northstar College')->where('branding.welcome_message', 'Your learning journey starts here.'));
    }

    public function test_branding_image_upload_saves_without_an_interrupted_password_confirmation_round_trip(): void
    {
        Storage::fake('local');
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::SuperAdministrator);

        $this->actingAs($superAdmin)->from('/admin/branding')->post('/admin/branding', [
            '_method' => 'put',
            'site_name' => 'Acadex',
            'primary_color' => '#1d4ed8',
            'accent_color' => '#0ea5e9',
            'welcome_heading' => 'Your college. Your journey. One place.',
            'welcome_message' => 'Stay connected to your college life.',
            'footer_text' => 'College student portal',
            'support_email' => '',
            'landing_hero_image' => UploadedFile::fake()->image('new-campus.jpg'),
        ])->assertRedirect('/admin/branding')->assertSessionHasNoErrors();

        $heroPath = SchoolSetting::branding()['landing_hero_image_path'];
        $this->assertNotNull($heroPath);
        Storage::disk('local')->assertExists($heroPath);
    }

    public function test_admin_can_delete_one_gallery_image_and_add_multiple_replacements(): void
    {
        Storage::fake('local');
        $oldImages = collect(['one.jpg', 'two.jpg', 'three.jpg'])
            ->map(fn (string $name): string => UploadedFile::fake()->image($name)->store('school-branding/landing', 'local'))
            ->all();
        $setting = SchoolSetting::query()->findOrFail(1);
        $setting->branding = [...SchoolSetting::brandingDefaults(), 'landing_gallery_image_paths' => $oldImages];
        $setting->save();

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::SuperAdministrator);
        $this->actingAs($superAdmin)->from('/admin/branding')->post('/admin/branding', [
            '_method' => 'put',
            'site_name' => 'Acadex',
            'primary_color' => '#1d4ed8',
            'accent_color' => '#0ea5e9',
            'welcome_heading' => 'Your college. Your journey. One place.',
            'welcome_message' => 'Stay connected to your college life.',
            'footer_text' => 'College student portal',
            'support_email' => '',
            'landing_gallery_remove' => [1],
            'landing_gallery_images' => [
                UploadedFile::fake()->image('four.jpg'),
                UploadedFile::fake()->image('five.jpg'),
            ],
        ])->assertRedirect('/admin/branding')->assertSessionHasNoErrors();

        $savedImages = SchoolSetting::branding()['landing_gallery_image_paths'];
        $this->assertCount(4, $savedImages);
        $this->assertSame($oldImages[0], $savedImages[0]);
        $this->assertSame($oldImages[2], $savedImages[1]);
        Storage::disk('local')->assertMissing($oldImages[1]);
        foreach (array_slice($savedImages, 2) as $path) {
            Storage::disk('local')->assertExists($path);
        }
    }

    public function test_admin_can_remove_one_default_gallery_photo_without_hiding_the_rest(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::SuperAdministrator);
        $this->actingAs($superAdmin)->from('/admin/branding')->post('/admin/branding', [
            '_method' => 'put',
            'site_name' => 'Acadex',
            'primary_color' => '#1d4ed8',
            'accent_color' => '#0ea5e9',
            'welcome_heading' => 'Your college. Your journey. One place.',
            'welcome_message' => 'Stay connected to your college life.',
            'footer_text' => 'College student portal',
            'support_email' => '',
            'landing_gallery_remove' => [0],
        ])->assertRedirect('/admin/branding')->assertSessionHasNoErrors();

        $branding = SchoolSetting::branding();
        $this->assertTrue($branding['landing_gallery_customized']);
        $this->assertSame(['default:college-community-default.jpg'], $branding['landing_gallery_image_paths']);
        $this->get(route('branding.landing-assets.show', 'gallery-0'))->assertOk();
        $this->get('/')->assertInertia(fn ($page) => $page->has('landing.gallery_images', 1));
    }

    public function test_super_administrator_can_restore_defaults_and_remove_uploaded_logo(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('old-logo.png')->store('school-branding', 'local');
        $heroPath = UploadedFile::fake()->image('old-hero.png')->store('school-branding/landing', 'local');
        $galleryPath = UploadedFile::fake()->image('old-gallery.png')->store('school-branding/landing', 'local');
        $setting = SchoolSetting::query()->findOrFail(1);
        $setting->branding = [...SchoolSetting::brandingDefaults(), 'site_name' => 'Custom campus', 'logo_path' => $path, 'landing_hero_image_path' => $heroPath, 'landing_gallery_image_paths' => [$galleryPath]];
        $setting->save();

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::SuperAdministrator);
        $this->actingAs($superAdmin)->withSession(['auth.password_confirmed_at' => time()])
            ->put('/admin/branding/reset', ['reason' => 'Restore the original portal branding'])
            ->assertRedirect();

        $this->assertSame(SchoolSetting::brandingDefaults(), SchoolSetting::branding());
        Storage::disk('local')->assertMissing($path);
        Storage::disk('local')->assertMissing($heroPath);
        Storage::disk('local')->assertMissing($galleryPath);
        $this->assertDatabaseHas('audit_logs', ['event' => 'school.branding.reset', 'reason' => 'Restore the original portal branding']);
    }

    public function test_legacy_default_welcome_copy_uses_college_wording(): void
    {
        $setting = SchoolSetting::query()->findOrFail(1);
        $setting->branding = [
            ...SchoolSetting::brandingDefaults(),
            'welcome_heading' => 'Your campus. Your journey. One place.',
            'welcome_message' => 'Stay connected to your college life. Find your subjects, view your grades, and keep up with what is happening on campus.',
        ];
        $setting->save();

        $branding = SchoolSetting::branding();

        $this->assertSame('Your college. Your journey. One place.', $branding['welcome_heading']);
        $this->assertStringContainsString('at school.', $branding['welcome_message']);
    }
}
