<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCapybaraPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('student-portal.view') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'is_visible' => ['required', 'boolean'],
            'show_display_name' => ['required', 'boolean'],
        ];
    }
}
