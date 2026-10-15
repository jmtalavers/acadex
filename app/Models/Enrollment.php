<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $id
 * @property int $student_id
 * @property int $course_offering_id
 * @property string|null $final_grade
 * @property string $status
 */
#[Fillable(['student_id', 'course_offering_id', 'status', 'final_grade', 'grade_published_at', 'grade_updated_by', 'grade_updated_at'])]
class Enrollment extends Model
{
    protected function casts(): array
    {
        return ['grade_published_at' => 'datetime'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<CourseOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }
}
