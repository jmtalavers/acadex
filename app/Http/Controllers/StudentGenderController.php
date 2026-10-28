<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentGenderController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['gender' => ['nullable', 'in:male,female']]);
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $student->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Your capybara appearance preference was saved.']);

        return back();
    }
}
