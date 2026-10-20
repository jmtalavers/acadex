<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $course_offering_id
 * @property string $attendance_date
 * @property int $started_by
 * @property string|null $token_hash
 * @property Carbon|null $token_expires_at
 * @property Carbon $expires_at
 * @property Carbon|null $closed_at
 */
#[Fillable(['course_offering_id', 'attendance_date', 'started_by', 'token_hash', 'token_expires_at', 'expires_at', 'closed_at'])]
class AttendanceQrSession extends Model
{
    protected function casts(): array
    {
        return ['attendance_date' => 'date', 'token_expires_at' => 'datetime', 'expires_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    /** @return BelongsTo<CourseOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }
}
