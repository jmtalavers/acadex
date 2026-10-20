<?php

namespace App\Http\Controllers;

use App\Models\AttendanceQrSession;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Faculty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FacultyAttendanceController extends Controller
{
    public function store(Request $request, int $offering): RedirectResponse
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $class = CourseOffering::query()->where('faculty_id', $faculty->id)->findOrFail($offering);
        abort_if(AttendanceQrSession::query()->where('course_offering_id', $class->id)->whereDate('attendance_date', now()->toDateString())->whereNull('closed_at')->where('expires_at', '>', now())->exists(), 422, 'Close the active QR check-in before recording attendance manually.');
        $data = $request->validate([
            'attendance_date' => ['required', 'date', 'before_or_equal:today'],
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*' => ['required', Rule::in(['present', 'absent', 'late', 'excused'])],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
        ]);
        $enrollments = Enrollment::query()->where('course_offering_id', $class->id)->where('status', 'enrolled')
            ->whereIn('id', array_keys($data['attendance']))->pluck('id')->all();
        abort_if(count($enrollments) !== count($data['attendance']), 422, 'Attendance can only be recorded for students enrolled in this class.');
        $enrolledCount = Enrollment::query()->where('course_offering_id', $class->id)->where('status', 'enrolled')->count();
        abort_if(count($enrollments) !== $enrolledCount, 422, 'Mark every enrolled student before saving attendance.');

        DB::transaction(function () use ($data, $enrollments, $request, $class): void {
            foreach ($enrollments as $enrollmentId) {
                AttendanceRecord::query()->updateOrCreate(
                    ['enrollment_id' => $enrollmentId, 'attendance_date' => $data['attendance_date']],
                    ['status' => $data['attendance'][$enrollmentId], 'note' => $data['notes'][$enrollmentId] ?? null, 'marked_by' => $request->user()->id],
                );
            }
            AuditLog::record($request->user(), 'faculty.attendance_saved', 'course_offering', 'Faculty recorded class attendance.', [
                'offering_id' => $class->id, 'attendance_date' => $data['attendance_date'], 'student_count' => count($enrollments),
            ]);
        });

        return back()->with('success', 'Attendance saved for '.$data['attendance_date'].'.');
    }
}
