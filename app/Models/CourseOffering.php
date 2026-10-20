<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int $id
 * @property int $course_id
 * @property int $academic_term_id
 * @property int|null $faculty_id
 * @property string $section
 * @property int $capacity
 * @property string|null $enrollment_status
 * @property string|null $meeting_days
 * @property string|null $starts_at
 * @property string|null $ends_at
 * @property int $seats_taken
 */
#[Fillable(['course_id', 'academic_term_id', 'faculty_id', 'section', 'instructor', 'schedule', 'room', 'capacity', 'enrollment_status', 'meeting_days', 'starts_at', 'ends_at', 'grade_submission_status', 'grade_submitted_at', 'grade_submitted_by', 'grade_reviewed_at', 'grade_reviewed_by', 'grade_review_note'])]
class CourseOffering extends Model
{
    protected function casts(): array
    {
        return ['capacity' => 'integer', 'grade_submitted_at' => 'datetime', 'grade_reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<AcademicTerm, $this> */
    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    /** @return BelongsTo<Faculty, $this> */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasMany<FacultyAssignmentRequest, $this> */
    public function facultyAssignmentRequests(): HasMany
    {
        return $this->hasMany(FacultyAssignmentRequest::class);
    }
}
