<?php

namespace App\Http\Controllers;

use App\Models\AttendanceQrSession;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentAttendanceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $enrollments = Enrollment::query()->with(['offering.course', 'offering.academicTerm'])
            ->where('student_id', $student->id)->whereIn('status', ['enrolled', 'completed'])->get();
        $records = AttendanceRecord::query()->with(['correctionRequests' => fn ($query) => $query->latest()])
            ->whereIn('enrollment_id', $enrollments->pluck('id'))->orderByDesc('attendance_date')->get()->groupBy('enrollment_id');
        $completedEnrollmentIds = AttendanceRecord::query()->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->whereDate('attendance_date', now()->toDateString())->pluck('enrollment_id')->all();
        $openQrOfferingIds = AttendanceQrSession::query()->whereIn('course_offering_id', $enrollments->pluck('course_offering_id'))
            ->whereDate('attendance_date', now()->toDateString())->whereNull('closed_at')->where('expires_at', '>', now())->pluck('course_offering_id')->all();

        return Inertia::render('student/attendance', [
            'attendanceQrCode' => $student->attendance_qr_code,
            'subjects' => $enrollments->map(function (Enrollment $enrollment) use ($records, $openQrOfferingIds, $completedEnrollmentIds): array {
                $attendance = $records->get($enrollment->id, collect());

                return [
                    'offeringId' => $enrollment->course_offering_id,
                    'course' => $enrollment->offering?->course?->code.' · '.$enrollment->offering?->course?->title,
                    'section' => $enrollment->offering?->section,
                    'term' => $enrollment->offering?->academicTerm?->name,
                    'qrCheckInOpen' => in_array($enrollment->course_offering_id, $openQrOfferingIds, true),
                    'qrCheckInCompleted' => in_array($enrollment->id, $completedEnrollmentIds, true),
                    'total' => $attendance->count(),
                    'present' => $attendance->where('status', 'present')->count(),
                    'late' => $attendance->where('status', 'late')->count(),
                    'absent' => $attendance->where('status', 'absent')->count(),
                    'excused' => $attendance->where('status', 'excused')->count(),
                    'records' => $attendance->take(10)->map(fn (AttendanceRecord $record): array => [
                        'id' => $record->id,
                        'date' => $record->attendance_date->format('M j, Y'),
                        'status' => $record->status,
                        'correctionStatus' => $record->correctionRequests->first()?->status,
                    ])->values()->all(),
                ];
            })->values()->all(),
        ]);
    }

    public function openQrSessions(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $offeringIds = Enrollment::query()->where('student_id', $student->id)->where('status', 'enrolled')->pluck('course_offering_id');
        $openIds = AttendanceQrSession::query()->whereIn('course_offering_id', $offeringIds)->whereDate('attendance_date', now()->toDateString())
            ->whereNull('closed_at')->where('expires_at', '>', now())->pluck('course_offering_id');

        return response()->json(['offering_ids' => $openIds]);
    }
}
