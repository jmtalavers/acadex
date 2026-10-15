<?php

namespace App\Actions\Access;

use App\Enums\Role as CampusRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\EmailVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UpdateUserAccess
{
    /** @param list<string> $roles */
    public function handle(User $actor, User $target, array $roles, bool $active, int $version, string $reason): void
    {
        DB::transaction(function () use ($actor, $target, $roles, $active, $version, $reason): void {
            // A common lock serializes privilege changes before checking invariants.
            Role::query()->orderBy('id')->lockForUpdate()->get();
            $actor = User::query()->findOrFail($actor->id);
            $target = User::query()->lockForUpdate()->findOrFail($target->id);
            abort_unless($actor->is_active && EmailVerification::satisfiedBy($actor), 403);
            Gate::forUser($actor)->authorize('user-access.update', $target);

            if ($target->access_version !== $version) {
                throw ValidationException::withMessages(['version' => 'Access changed since this page was opened. Reload before saving.']);
            }
            foreach ($roles as $name) {
                $role = CampusRole::tryFrom($name);
                if ($role === null || ($role->isAdministrator() && ! $actor->hasRole(CampusRole::SuperAdministrator))) {
                    throw ValidationException::withMessages(['roles' => 'Only a Super Administrator may assign administrator roles.']);
                }
            }
            if ($target->hasRole(CampusRole::SuperAdministrator) && (! $active || ! in_array(CampusRole::SuperAdministrator->value, $roles, true))) {
                $otherAdministrators = User::role(CampusRole::SuperAdministrator)->where('is_active', true)->whereKeyNot($target->id)->exists();
                if (! $otherAdministrators) {
                    throw ValidationException::withMessages(['roles' => 'At least one active Super Administrator must remain.']);
                }
            }

            $before = ['roles' => $target->roleNames(), 'is_active' => $target->is_active];
            $target->syncRoles($roles);
            $target->is_active = $active;
            $target->remember_token = null;
            $target->access_version++;
            $target->save();

            // Revoke existing database sessions after any role or activation change.
            DB::table('sessions')->where('user_id', $target->id)->delete();
            AuditLog::record($actor, 'user.access.updated', 'user:'.$target->id, $reason, [
                'before' => $before, 'after' => ['roles' => $target->roleNames(), 'is_active' => $active],
            ]);
        }, 3);
    }
}
