<?php

namespace App\Http\Controllers;

use App\Models\AttendanceQrSession;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AttendanceQrController extends Controller
{
    public function start(Request $request, int $offering): RedirectResponse
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $class = CourseOffering::query()->where('faculty_id', $faculty->id)->findOrFail($offering);
        $date = now()->toDateString();
        $roster = Enrollment::query()->where('course_offering_id', $class->id)->where('status', 'enrolled')->pluck('id');
        if ($roster->isEmpty()) {
            return $this->redirectWithQrError('There are no enrolled students in this subject to check in.');
        }
        if (AttendanceQrSession::query()->where('course_offering_id', $class->id)->whereDate('attendance_date', $date)->whereNull('closed_at')->where('expires_at', '>', now())->exists()) {
            return $this->redirectWithQrError('QR attendance is already open for this subject.');
        }
        if (AttendanceRecord::query()->whereIn('enrollment_id', $roster)->whereDate('attendance_date', $date)->exists()) {
            return $this->redirectWithQrError('Attendance has already been recorded for at least one student today. Continue using the class roster to manage today’s attendance.');
        }

        $session = AttendanceQrSession::query()->create([
            'course_offering_id' => $class->id,
            'attendance_date' => $date,
            'started_by' => $request->user()->id,
            'expires_at' => now()->addMinutes(20),
        ]);
        AuditLog::record($request->user(), 'faculty.attendance_qr_opened', 'attendance_qr_session', 'Faculty opened a QR attendance check-in.', ['session_id' => $session->id, 'offering_id' => $class->id]);

        return back()->with('success', 'QR check-in is open for 20 minutes.');
    }

    public function challenge(Request $request, int $offering): JsonResponse
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $class = CourseOffering::query()->where('faculty_id', $faculty->id)->findOrFail($offering);
        $session = AttendanceQrSession::query()->where('course_offering_id', $class->id)->whereDate('attendance_date', now()->toDateString())
            ->whereNull('closed_at')->latest('id')->firstOrFail();
        if ($session->expires_at->isPast()) {
            $this->finalizeSession($session, $class, $request);

            return response()->json(['message' => 'The 20-minute check-in window has ended. Unchecked students were marked absent.'], 410);
        }
        $enrollmentIds = Enrollment::query()->where('course_offering_id', $class->id)->where('status', 'enrolled')->pluck('id');
        $checkedInCount = AttendanceRecord::query()->whereIn('enrollment_id', $enrollmentIds)->whereDate('attendance_date', $session->attendance_date)->whereIn('status', ['present', 'late'])->count();

        return response()->json([
            'session_expires_at' => $session->expires_at->toIso8601String(),
            'checked_in_count' => $checkedInCount,
        ]);
    }

    public function close(Request $request, int $offering): RedirectResponse
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $class = CourseOffering::query()->where('faculty_id', $faculty->id)->findOrFail($offering);
        $session = AttendanceQrSession::query()->where('course_offering_id', $class->id)->whereDate('attendance_date', now()->toDateString())->whereNull('closed_at')->latest('id')->firstOrFail();

        $this->finalizeSession($session, $class, $request);

        return back()->with('success', 'QR check-in closed. Students who did not check in are marked absent.');
    }

    private function finalizeSession(AttendanceQrSession $session, CourseOffering $class, Request $request): void
    {
        DB::transaction(function () use ($session, $class, $request): void {
            $session->update(['closed_at' => now(), 'token_hash' => null, 'token_expires_at' => null]);
            $enrollments = Enrollment::query()->where('course_offering_id', $class->id)->where('status', 'enrolled')->get();
            foreach ($enrollments as $enrollment) {
                AttendanceRecord::query()->firstOrCreate(
                    ['enrollment_id' => $enrollment->id, 'attendance_date' => $session->attendance_date],
                    ['status' => 'absent', 'note' => 'Did not check in using the class QR code.', 'marked_by' => $request->user()->id],
                );
            }
            AuditLog::record($request->user(), 'faculty.attendance_qr_closed', 'attendance_qr_session', 'Faculty closed QR check-in and marked remaining students absent.', ['session_id' => $session->id, 'offering_id' => $class->id]);
        });
    }

    public function scanStudent(Request $request, int $offering): RedirectResponse
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $class = CourseOffering::query()->where('faculty_id', $faculty->id)->findOrFail($offering);
        $data = $request->validate(['qr_code' => ['required', 'uuid']]);
        $student = Student::query()->where('attendance_qr_code', $data['qr_code'])->firstOrFail();
        $enrollment = Enrollment::query()->where('student_id', $student->id)->where('course_offering_id', $class->id)->where('status', 'enrolled')->first();
        if (! $enrollment) {
            throw ValidationException::withMessages(['qr_code' => 'This student is not enrolled in this subject.']);
        }
        $session = AttendanceQrSession::query()->where('course_offering_id', $class->id)->whereDate('attendance_date', now()->toDateString())
            ->whereNull('closed_at')->where('expires_at', '>', now())->latest('id')->firstOrFail();

        $existing = AttendanceRecord::query()->where('enrollment_id', $enrollment->id)->whereDate('attendance_date', $session->attendance_date)->first();
        if ($existing) {
            return back()->with('success', $student->student_number.' is already marked '.$existing->status.'.');
        }
        $status = now()->diffInSeconds($session->created_at) <= 300 ? 'present' : 'late';
        $record = DB::transaction(function () use ($enrollment, $session, $request, $status): AttendanceRecord {
            $locked = AttendanceQrSession::query()->lockForUpdate()->findOrFail($session->id);
            abort_if($locked->closed_at || $locked->expires_at->isPast(), 422, 'The QR attendance check-in has closed.');

            $record = AttendanceRecord::query()->firstOrCreate(
                ['enrollment_id' => $enrollment->id, 'attendance_date' => $locked->attendance_date],
                ['status' => $status, 'note' => 'Faculty scanned the student attendance QR code.', 'marked_by' => $request->user()->id],
            );
            if ($record->wasRecentlyCreated) {
                AuditLog::record($request->user(), 'faculty.student_attendance_qr_scanned', 'attendance_record', 'Faculty scanned a student’s reusable attendance QR code.', ['record_id' => $record->id, 'session_id' => $locked->id]);
            }

            return $record;
        });

        return back()->with('success', $student->student_number.' marked '.$record->status.'.');
    }

    public function selfCheckIn(Request $request, int $offering): RedirectResponse
    {
        $data = $request->validate(['qr_code' => ['required', 'uuid']]);
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        if (! hash_equals($student->attendance_qr_code, $data['qr_code'])) {
            throw ValidationException::withMessages(['qr_code' => 'Scan your own reusable student attendance QR.']);
        }
        $enrollment = Enrollment::query()->where('student_id', $student->id)->where('course_offering_id', $offering)->where('status', 'enrolled')->firstOrFail();
        $session = AttendanceQrSession::query()->where('course_offering_id', $offering)->whereDate('attendance_date', now()->toDateString())
            ->whereNull('closed_at')->where('expires_at', '>', now())->latest('id')->first();
        if (! $session) {
            throw ValidationException::withMessages(['qr_code' => 'Attendance is not open for this subject. Ask your faculty to open the attendance window.']);
        }
        $status = now()->diffInSeconds($session->created_at) <= 300 ? 'present' : 'late';
        $record = DB::transaction(function () use ($enrollment, $session, $request, $status): AttendanceRecord {
            $locked = AttendanceQrSession::query()->lockForUpdate()->findOrFail($session->id);
            if ($locked->closed_at || $locked->expires_at->isPast()) {
                throw ValidationException::withMessages(['qr_code' => 'Attendance check-in has closed.']);
            }
            $record = AttendanceRecord::query()->firstOrCreate(
                ['enrollment_id' => $enrollment->id, 'attendance_date' => $locked->attendance_date],
                ['status' => $status, 'note' => 'Student scanned their reusable attendance QR.', 'marked_by' => $request->user()->id],
            );
            if ($record->wasRecentlyCreated) {
                AuditLog::record($request->user(), 'student.attendance_qr_self_checked_in', 'attendance_record', 'Student checked in using their reusable attendance QR.', ['record_id' => $record->id, 'session_id' => $locked->id]);
            }

            return $record;
        });

        return back()->with('success', $record->wasRecentlyCreated ? 'Attendance checked in as '.$record->status.'.' : 'Your attendance is already recorded as '.$record->status.'.');
    }

    private function redirectWithQrError(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back();
    }
}
