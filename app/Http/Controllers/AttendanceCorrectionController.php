<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CourseOffering;
use App\Models\Faculty;
use App\Models\Student;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AttendanceCorrectionController extends Controller
{
    public function store(Request $request, AttendanceRecord $record): RedirectResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($record->enrollment()->where('student_id', $student->id)->exists(), 403);
        $data = $request->validate([
            'requested_status' => ['required', Rule::in(['present', 'late', 'absent', 'excused'])],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $correction = DB::transaction(function () use ($record, $request, $data): AttendanceCorrectionRequest {
            $lockedRecord = AttendanceRecord::query()->lockForUpdate()->findOrFail($record->id);
            if ($lockedRecord->correctionRequests()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['reason' => 'There is already a pending correction request for this class meeting.']);
            }

            return AttendanceCorrectionRequest::query()->create([
                'attendance_record_id' => $lockedRecord->id,
                'requested_by' => $request->user()->id,
                ...$data,
                'status' => 'pending',
            ]);
        });
        $record->loadMissing('enrollment.offering.faculty.user');
        $facultyUser = $record->enrollment?->offering?->faculty?->user;
        $facultyUser?->notify(new SubjectActivityNotification([
            'title' => 'Attendance correction requested',
            'message' => $request->user()->name.' requested a correction for attendance on '.$record->attendance_date->format('M j, Y').'.',
            'url' => '/faculty/classes/'.$record->enrollment->course_offering_id,
            'activity' => 'attendance',
        ]));
        AuditLog::record($request->user(), 'student.attendance_correction_requested', 'attendance_correction_request', 'Student requested an attendance correction.', ['request_id' => $correction->id, 'attendance_record_id' => $record->id, 'requested_status' => $correction->requested_status]);

        return back()->with('success', 'Correction request sent to your faculty.');
    }

    public function review(Request $request, int $offering, AttendanceCorrectionRequest $correction): RedirectResponse
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $class = CourseOffering::query()->where('faculty_id', $faculty->id)->findOrFail($offering);
        abort_unless($correction->attendanceRecord()->whereHas('enrollment', fn ($query) => $query->where('course_offering_id', $class->id))->exists(), 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $correction, $data, $class): void {
            $locked = AttendanceCorrectionRequest::query()->with('attendanceRecord.enrollment.student.user')->lockForUpdate()->findOrFail($correction->id);
            if ($locked->status !== 'pending' || $locked->attendanceRecord->enrollment->course_offering_id !== $class->id) {
                throw ValidationException::withMessages(['decision' => 'This request was already reviewed or does not belong to this subject.']);
            }
            if ($data['decision'] === 'approved') {
                $locked->attendanceRecord->update(['status' => $locked->requested_status]);
            }
            $locked->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'review_note' => $data['review_note'] ?? null,
                'reviewed_at' => now(),
            ]);
            $locked->requester->notify(new SubjectActivityNotification([
                'title' => 'Attendance correction reviewed',
                'message' => 'Your attendance correction request was '.$data['decision'].'.',
                'url' => '/student/subjects/'.$class->id,
                'activity' => 'attendance',
            ]));
            AuditLog::record($request->user(), 'faculty.attendance_correction_reviewed', 'attendance_correction_request', 'Faculty reviewed a student attendance correction request.', ['request_id' => $locked->id, 'decision' => $data['decision']]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Attendance correction request '.$data['decision'].'.']);

        return back();
    }
}
