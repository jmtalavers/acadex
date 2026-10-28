<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherXpAwardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('faculty.view') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $maxStudents = (int) config('capybara-world.teacher_limits.max_students_per_award', 50);

        return [
            'offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'student_ids' => ['required', 'array', 'min:1', 'max:'.$maxStudents],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:students,id'],
            'activity' => ['required', 'string', Rule::in(array_keys(config('capybara-world.activities', [])))],
            'reason' => ['required', 'string', 'min:5', 'max:500', 'not_regex:/^\s*$/'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }
}
