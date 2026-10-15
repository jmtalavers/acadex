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
        return ['registration_enabled' => 'boolean', 'version' => 'integer'];
    }

    public static function registrationEnabled(): bool
    {
        return self::query()->find(1)->registration_enabled ?? false;
    }
}
