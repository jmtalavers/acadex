<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int $id
 * @property int $user_id
 * @property int $department_id
 * @property string $employee_number
 * @property string $employment_status
 */
#[Fillable(['user_id', 'department_id', 'employee_number', 'employment_status'])]
class Faculty extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return HasMany<CourseOffering, $this> */
    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }

    /** @return HasMany<TeacherXpAward, $this> */
    public function capybaraXpAwards(): HasMany
    {
        return $this->hasMany(TeacherXpAward::class);
    }
}
