<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/** @property int $id
 * @property int $user_id
 * @property int $program_id
 * @property int|null $curriculum_id
 * @property string|null $gender
 * @property string $student_number
 * @property int $year_level
 * @property string $status
 * @property string $attendance_qr_code
 */
#[Fillable(['user_id', 'gender', 'program_id', 'curriculum_id', 'student_number', 'admission_date', 'year_level', 'status'])]
class Student extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Student $student): void {
            $student->attendance_qr_code ??= (string) Str::uuid();
        });

        static::created(function (Student $student): void {
            $student->capybara()->firstOrCreate([]);
        });
    }

    protected function casts(): array
    {
        return ['admission_date' => 'date', 'year_level' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return BelongsTo<Curriculum, $this> */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasOne<StudentPet, $this> */
    public function capybara(): HasOne
    {
        return $this->hasOne(StudentPet::class);
    }
}
