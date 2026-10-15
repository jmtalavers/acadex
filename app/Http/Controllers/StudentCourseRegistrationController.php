<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class StudentCourseRegistrationController extends Controller
{
    public function index(): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Class enrollment is managed by the Registrar. Your assigned subjects are available in My Subjects.',
        ]);

        return redirect()->route('student.subjects');
    }
}
