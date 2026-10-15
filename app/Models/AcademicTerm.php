<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int $id
 * @property int|null $academic_year_id
 * @property string $name
 * @property bool $is_current
 * @property string $status
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property CarbonImmutable|null $enrollment_opens_on
 * @property CarbonImmutable|null $enrollment_closes_on
 */
#[Fillable(['academic_year_id', 'name', 'starts_on', 'ends_on', 'enrollment_opens_on', 'enrollment_closes_on', 'status', 'is_current'])]
class AcademicTerm extends Model
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date', 'ends_on' => 'date',
            'enrollment_opens_on' => 'date', 'enrollment_closes_on' => 'date',
            'is_current' => 'boolean',
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return HasMany<CourseOffering, $this> */
    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }

    /** @param Builder<AcademicTerm> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('is_current', true);
    }
}
