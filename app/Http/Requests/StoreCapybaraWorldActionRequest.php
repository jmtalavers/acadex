<?php

namespace App\Http\Requests;

use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCapybaraWorldActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->can('student-portal.view')
            && Student::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['walk', 'idle', 'pet', 'wave', 'sit', 'cheer'])],
            'x' => ['required_if:action,walk', 'nullable', 'numeric', 'between:5,95'],
            'y' => ['required_if:action,walk', 'nullable', 'numeric', 'between:36,89'],
        ];
    }
}
