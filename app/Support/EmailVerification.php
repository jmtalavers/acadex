<?php

namespace App\Support;

use App\Models\User;

class EmailVerification
{
    public static function bypassed(): bool
    {
        return app()->environment('local') && config('development.skip_email_verification') === true;
    }

    public static function satisfiedBy(User $user): bool
    {
        return self::bypassed() || $user->hasVerifiedEmail();
    }
}
