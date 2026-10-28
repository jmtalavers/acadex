<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['student_id', 'total_xp', 'level', 'is_visible', 'show_display_name'])]
class StudentPet extends Model
{
    protected function casts(): array
    {
        return [
            'total_xp' => 'integer',
            'level' => 'integer',
            'is_visible' => 'boolean',
            'show_display_name' => 'boolean',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return HasMany<CapybaraXpTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(CapybaraXpTransaction::class);
    }

    /** @return HasMany<CapybaraAppearanceUnlock, $this> */
    public function appearanceUnlocks(): HasMany
    {
        return $this->hasMany(CapybaraAppearanceUnlock::class);
    }
}
