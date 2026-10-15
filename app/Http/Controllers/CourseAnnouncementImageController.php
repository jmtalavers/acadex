<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CourseAnnouncementImage;
use App\Models\Faculty;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseAnnouncementImageController extends Controller
{
    public function show(Request $request, CourseAnnouncementImage $image): StreamedResponse
    {
        $announcement = $image->announcement()->with('offering')->firstOrFail();
        $offering = $announcement->offering;

        $authorized = $request->user()->hasRole(Role::Faculty)
            ? Faculty::query()->where('user_id', $request->user()->id)->whereKey($offering->faculty_id)->exists()
            : Student::query()->where('user_id', $request->user()->id)->whereHas('enrollments', fn ($query) => $query->where('course_offering_id', $offering->id)->where('status', 'enrolled'))->exists();

        abort_unless($authorized, 403);

        return Storage::disk('local')->response($image->path, $image->alt_text ?? 'Announcement image', [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
