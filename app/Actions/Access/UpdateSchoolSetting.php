<?php

namespace App\Actions\Access;

use App\Models\AuditLog;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Support\EmailVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UpdateSchoolSetting
{
    public function handle(User $actor, bool $enabled, int $version, string $reason): void
    {
        DB::transaction(function () use ($actor, $enabled, $version, $reason): void {
            Role::query()->orderBy('id')->lockForUpdate()->get();
            $actor = User::query()->findOrFail($actor->id);
            abort_unless($actor->is_active && EmailVerification::satisfiedBy($actor), 403);
            Gate::forUser($actor)->authorize('settings.manage');
            $setting = SchoolSetting::query()->lockForUpdate()->findOrFail(1);
            if ($setting->version !== $version) {
                throw ValidationException::withMessages(['version' => 'Settings changed since this page was opened. Reload before saving.']);
            }
            $previous = $setting->registration_enabled;
            $setting->registration_enabled = $enabled;
            $setting->version++;
            $setting->save();
            AuditLog::record($actor, 'school.registration.updated', 'school:1', $reason, [
                'before' => $previous, 'after' => $enabled,
            ]);
        }, 3);
    }
}
