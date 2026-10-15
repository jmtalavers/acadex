<?php

namespace Database\Seeders;

use App\Enums\Role as CampusRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;
use Spatie\Permission\Models\Role;

class DevelopmentUserSeeder extends Seeder
{
    /**
     * Create one predictable, verified, local test account for each Acadex role.
     * Existing accounts are left untouched, including accounts that already use a demo email.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Development user accounts may only be seeded in local or testing environments.');
        }

        $accounts = [
            [CampusRole::SuperAdministrator, 'Acadex Super Administrator', 'superadmin@campusone.test'],
            [CampusRole::SchoolAdministrator, 'Acadex School Administrator', 'schooladmin@campusone.test'],
            [CampusRole::Registrar, 'Acadex Registrar', 'registrar@campusone.test'],
            [CampusRole::AccountingStaff, 'Acadex Accounting Staff', 'accounting@campusone.test'],
            [CampusRole::DepartmentHead, 'Acadex Department Head', 'departmenthead@campusone.test'],
            [CampusRole::Faculty, 'Acadex Faculty', 'faculty@campusone.test'],
            [CampusRole::Student, 'Acadex Student', 'student@campusone.test'],
        ];

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as [$campusRole, $name, $email]) {
                if (User::query()->where('email', $email)->exists()) {
                    $this->command->warn("Skipped {$email}; an account with that email already exists.");

                    continue;
                }

                $user = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => 'CampusOne-Test-2026!',
                ]);
                $user->forceFill(['email_verified_at' => Carbon::now()])->save();
                $user->syncRoles(Role::findByName($campusRole->value, 'web'));
            }
        });

        $this->command->info('Acadex development accounts are ready. Existing matching accounts were not changed.');
    }
}
