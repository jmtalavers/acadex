<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** @property int $id
 * @property string $code
 * @property string $title
 * @property int|null $department_id
 * @property string $units
 * @property string $total_units
 * @property string $status
 */
#[Fillable(['department_id', 'code', 'title', 'description', 'units', 'lecture_units', 'laboratory_units', 'total_units', 'lecture_hours', 'laboratory_hours', 'status'])]
class Course extends Model
{
    protected function casts(): array
    {
        return [
            'units' => 'decimal:1', 'lecture_units' => 'decimal:1', 'laboratory_units' => 'decimal:1',
            'total_units' => 'decimal:1', 'lecture_hours' => 'decimal:1', 'laboratory_hours' => 'decimal:1',
        ];
    }

    /** @return BelongsToMany<Course, $this, Pivot, 'pivot'> */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'course_prerequisites', 'course_id', 'prerequisite_course_id')
            ->withPivot(['type'])->withTimestamps();
    }

    /** @return BelongsToMany<Course, $this, Pivot, 'pivot'> */
    public function requiredBy(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'course_prerequisites', 'prerequisite_course_id', 'course_id')
            ->withPivot(['type'])->withTimestamps();
    }

    /** @return HasMany<CurriculumCourse, $this> */
    public function curriculumEntries(): HasMany
    {
        return $this->hasMany(CurriculumCourse::class);
    }

    /** @return HasMany<CourseOffering, $this> */
    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
