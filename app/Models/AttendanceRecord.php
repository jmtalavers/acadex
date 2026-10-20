<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $enrollment_id
 * @property string $attendance_date
 * @property string $status
 * @property string|null $note
 * @property int $marked_by
 * @property Carbon|null $created_at
 */
#[Fillable(['enrollment_id', 'attendance_date', 'status', 'note', 'marked_by'])]
class AttendanceRecord extends Model
{
    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    /** @return HasMany<AttendanceCorrectionRequest, $this> */
    public function correctionRequests(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }
}
