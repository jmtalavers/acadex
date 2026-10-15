<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** @property int $id
 * @property int $program_id
 * @property int $academic_year_id
 * @property int $version
 * @property string $status
 */
#[Fillable(['program_id', 'academic_year_id', 'code', 'name', 'version', 'status'])]
class Curriculum extends Model
{
    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsToMany<Course, $this, Pivot, 'pivot'> */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'curriculum_courses')
            ->withPivot(['id', 'recommended_year_level', 'recommended_semester', 'classification', 'display_order'])
            ->withTimestamps();
    }

    /** @return HasMany<CurriculumCourse, $this> */
    public function courseEntries(): HasMany
    {
        return $this->hasMany(CurriculumCourse::class);
    }

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
