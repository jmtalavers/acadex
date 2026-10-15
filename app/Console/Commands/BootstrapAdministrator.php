<?php

namespace App\Console\Commands;

use App\Enums\Role as CampusRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class BootstrapAdministrator extends Command
{
    protected $signature = 'campusone:bootstrap-admin {email : Email of the initial Super Administrator}';

    protected $description = 'Create the first Super Administrator interactively, without default credentials';

    public function handle(): int
    {
        if (User::role(CampusRole::SuperAdministrator)->exists()) {
            $this->error('A Super Administrator already exists. Use User Management for further assignments.');

            return self::FAILURE;
        }
        $email = strtolower((string) $this->argument('email'));
        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255', 'unique:users,email']]);
        if ($validator->fails()) {
            $this->error('Use a valid, unused institutional email address.');

            return self::FAILURE;
        }
        $name = $this->ask('Full name');
        $password = $this->secret('Password (at least 12 characters, mixed case, number, symbol)');
        $confirmation = $this->secret('Confirm password');
        $validator = Validator::make(['name' => $name, 'password' => $password, 'password_confirmation' => $confirmation], [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($validator->fails()) {
            $this->error('Name or password validation failed. Nothing was created.');

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($name, $email, $password): bool {
            Role::query()->orderBy('id')->lockForUpdate()->get();
            if (User::role(CampusRole::SuperAdministrator)->exists()) {
                return false;
            }
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->syncRoles([CampusRole::SuperAdministrator]);
            AuditLog::record(null, 'user.bootstrap', 'user:'.$user->id, 'Initial administrator provisioned from the local console.', ['roles' => $user->roleNames()]);

            return true;
        }, 3);
        if (! $created) {
            $this->error('Another administrator was created concurrently. Nothing was changed.');

            return self::FAILURE;
        }
        $this->info('Administrator created. Sign in, verify your email, then configure MFA in Security settings.');
        $this->line('Public registration remains disabled. No credentials were written to a file.');

        return self::SUCCESS;
    }
}
