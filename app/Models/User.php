<?php

namespace App\Models;

use App\Enums\Role;
use App\Support\EmailVerification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property int $access_version
 * @property bool $is_active
 * @property bool $must_change_password
 * @property-read Collection<int, \Spatie\Permission\Models\Role> $roles
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'must_change_password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    protected $attributes = ['is_active' => true, 'access_version' => 0];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            $user->assignRole(Role::Student);
        });
    }

    /** @return list<string> */
    public function roleNames(): array
    {
        $names = [];
        foreach ($this->roles as $role) {
            $names[] = $role->name;
        }
        sort($names);

        return $names;
    }

    /** @return list<string> */
    public function permissionNames(): array
    {
        $names = [];
        foreach ($this->getAllPermissions() as $permission) {
            if (is_string($permission->name)) {
                $names[] = $permission->name;
            }
        }
        sort($names);

        return $names;
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    public function studentApplication(): HasOne
    {
        return $this->hasOne(StudentApplication::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function sendEmailVerificationNotification(): void
    {
        if (! EmailVerification::bypassed()) {
            parent::sendEmailVerificationNotification();
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'access_version' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
