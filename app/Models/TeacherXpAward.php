<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Fillable(['faculty_id', 'awarded_by', 'course_offering_id', 'idempotency_key', 'activity', 'reason', 'xp_per_student', 'student_count'])]
class TeacherXpAward extends Model
{
    protected function casts(): array
    {
        return [
            'xp_per_student' => 'integer',
            'student_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Teacher XP award history is immutable.'));
        static::deleting(fn (): never => throw new LogicException('Teacher XP award history is immutable.'));
    }

    /** @return BelongsTo<Faculty, $this> */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'awarded_by');
    }

    /** @return BelongsTo<CourseOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    /** @return HasMany<CapybaraXpTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(CapybaraXpTransaction::class);
    }
}
