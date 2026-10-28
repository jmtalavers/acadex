<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_pet_id', 'unlock_key', 'level_required', 'unlocked_at'])]
class CapybaraAppearanceUnlock extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'level_required' => 'integer',
            'unlocked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudentPet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(StudentPet::class, 'student_pet_id');
    }
}
