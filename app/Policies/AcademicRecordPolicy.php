<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AcademicRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('academic.manage');
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can('academic.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('academic.manage');
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can('academic.manage');
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can('academic.manage');
    }
}
