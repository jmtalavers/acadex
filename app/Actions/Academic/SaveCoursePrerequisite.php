<?php

namespace App\Actions\Academic;

use App\Models\Course;
use App\Models\CoursePrerequisite;
use Illuminate\Validation\ValidationException;

class SaveCoursePrerequisite
{
    /** @param array<string, mixed> $attributes */
    public function handle(?CoursePrerequisite $record, array $attributes): CoursePrerequisite
    {
        $courseId = (int) $attributes['course_id'];
        $prerequisiteId = (int) $attributes['prerequisite_course_id'];

        $frontier = [$prerequisiteId];
        $visited = [];
        while ($frontier !== []) {
            $current = array_pop($frontier);
            if ($current === $courseId) {
                throw ValidationException::withMessages(['prerequisite_course_id' => 'This relationship would create a circular course prerequisite.']);
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;
            $frontier = [...$frontier, ...Course::query()->findOrFail($current)->prerequisites()->pluck('courses.id')->map(fn ($id): int => (int) $id)->all()];
        }

        $record ??= new CoursePrerequisite;
        $record->fill($attributes);
        $record->save();

        return $record;
    }
}
