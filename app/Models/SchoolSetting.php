<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property bool $registration_enabled
 * @property int $version
 */
class SchoolSetting extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['registration_enabled' => 'boolean', 'version' => 'integer', 'branding' => 'array'];
    }

    /** @return array<string, mixed> */
    public static function branding(): array
    {
        $branding = array_merge(self::brandingDefaults(), self::query()->find(1)?->branding ?? []);
        $branding['landing_gallery_image_paths'] = is_array($branding['landing_gallery_image_paths'])
            ? array_values(array_filter($branding['landing_gallery_image_paths'], 'is_string'))
            : [];
        $branding['landing_gallery_customized'] = (bool) $branding['landing_gallery_customized'] || $branding['landing_gallery_image_paths'] !== [];

        // Replace legacy built-in copy without overriding custom CMS text.
        if ($branding['welcome_heading'] === 'Your campus. Your journey. One place.') {
            $branding['welcome_heading'] = 'Your college. Your journey. One place.';
        }
        if ($branding['welcome_message'] === 'Stay connected to your college life. Find your subjects, view your grades, and keep up with what is happening on campus.') {
            $branding['welcome_message'] = 'Stay connected to your college life. Find your subjects, view your grades, and keep up with what is happening at school.';
        }

        return $branding;
    }

    /** @return array<string, mixed> */
    public static function brandingDefaults(): array
    {
        return [
            'site_name' => 'Acadex',
            'primary_color' => '#1d4ed8',
            'accent_color' => '#0ea5e9',
            'welcome_heading' => 'Your college. Your journey. One place.',
            'welcome_message' => 'Stay connected to your college life. Find your subjects, view your grades, and keep up with what is happening at school.',
            'footer_text' => 'College student portal',
            'support_email' => '',
            'logo_path' => null,
            'landing_hero_image_path' => null,
            'landing_hero_position_x' => 50,
            'landing_hero_position_y' => 50,
            'landing_hero_zoom' => 1,
            'landing_gallery_image_paths' => [],
            'landing_gallery_customized' => false,
        ];
    }

    public static function registrationEnabled(): bool
    {
        return self::query()->find(1)->registration_enabled ?? false;
    }
}
