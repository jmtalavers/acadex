<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int $id
 * @property int $college_id
 * @property string $code
 * @property string $name
 * @property string $status
 */
#[Fillable(['college_id', 'head_user_id', 'code', 'name', 'description', 'status'])]
class Department extends Model
{
    /** @return BelongsTo<College, $this> */
    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    /** @return BelongsTo<User, $this> */
    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    /** @return HasMany<Program, $this> */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    /** @return HasMany<Faculty, $this> */
    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }
}
