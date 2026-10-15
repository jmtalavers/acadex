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

    /** @return array{site_name:string,primary_color:string,accent_color:string,welcome_heading:string,welcome_message:string,footer_text:string,support_email:string,logo_path:?string} */
    public static function branding(): array
    {
        return array_merge(self::brandingDefaults(), self::query()->find(1)?->branding ?? []);
    }

    /** @return array{site_name:string,primary_color:string,accent_color:string,welcome_heading:string,welcome_message:string,footer_text:string,support_email:string,logo_path:null} */
    public static function brandingDefaults(): array
    {
        return [
            'site_name' => 'Acadex',
            'primary_color' => '#1d4ed8',
            'accent_color' => '#0ea5e9',
            'welcome_heading' => 'Your campus. Your journey. One place.',
            'welcome_message' => 'Stay connected to your college life. Find your subjects, view your grades, and keep up with what is happening on campus.',
            'footer_text' => 'College student portal',
            'support_email' => '',
            'logo_path' => null,
        ];
    }

    public static function registrationEnabled(): bool
    {
        return self::query()->find(1)->registration_enabled ?? false;
    }
}
