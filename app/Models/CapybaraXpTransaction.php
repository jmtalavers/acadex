<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/** @property Carbon|null $created_at */
#[Fillable(['student_pet_id', 'teacher_xp_award_id', 'actor_user_id', 'reverses_transaction_id', 'type', 'xp_delta', 'level_before', 'level_after', 'reason'])]
class CapybaraXpTransaction extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'xp_delta' => 'integer',
            'level_before' => 'integer',
            'level_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Capybara XP transactions are immutable.'));
        static::deleting(fn (): never => throw new LogicException('Capybara XP transactions are immutable.'));
    }

    /** @return BelongsTo<StudentPet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(StudentPet::class, 'student_pet_id');
    }

    /** @return BelongsTo<TeacherXpAward, $this> */
    public function award(): BelongsTo
    {
        return $this->belongsTo(TeacherXpAward::class, 'teacher_xp_award_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /** @return BelongsTo<CapybaraXpTransaction, $this> */
    public function reversedTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_transaction_id');
    }

    /** @return HasOne<CapybaraXpTransaction, $this> */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_transaction_id');
    }
}
