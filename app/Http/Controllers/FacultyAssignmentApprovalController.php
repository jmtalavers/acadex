<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FacultyAssignmentRequest;
use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FacultyAssignmentApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->hasRole([Role::SuperAdministrator, Role::SchoolAdministrator]), 403);
        $requests = FacultyAssignmentRequest::query()->with(['offering.course.department', 'offering.academicTerm', 'offering.faculty.user', 'faculty.user', 'requester'])
            ->where('status', 'pending')->orderBy('created_at')->get();

        return Inertia::render('admin/faculty-assignments', ['requests' => $requests->map(fn (FacultyAssignmentRequest $assignment): array => [
            'id' => $assignment->id, 'course' => $assignment->offering?->course?->code.' · '.$assignment->offering?->course?->title,
            'department' => $assignment->offering?->course?->department?->name, 'section' => $assignment->offering?->section,
            'term' => $assignment->offering?->academicTerm?->name, 'units' => (float) $assignment->offering->course->total_units,
            'currentFaculty' => $assignment->offering?->faculty?->user?->name, 'proposedFaculty' => $assignment->faculty?->user?->name,
            'requestedBy' => $assignment->requester?->name, 'requestNote' => $assignment->request_note,
            'createdAt' => $assignment->created_at?->timezone('Asia/Manila')->format('M j, Y · g:i A'),
        ])->all()]);
    }

    public function approve(Request $request, int $assignment): RedirectResponse
    {
        abort_unless($request->user()->hasRole([Role::SuperAdministrator, Role::SchoolAdministrator]), 403);
        $record = DB::transaction(function () use ($request, $assignment): FacultyAssignmentRequest {
            $record = FacultyAssignmentRequest::query()->with(['faculty.user', 'requester', 'offering.course'])->lockForUpdate()->findOrFail($assignment);
            abort_unless($record->status === 'pending', 409, 'This request has already been reviewed.');
            abort_unless($record->faculty->employment_status === 'active' && $record->offering->course->department_id === $record->faculty->department_id, 422, 'The proposed faculty member is no longer eligible for this department.');
            $record->offering->update(['faculty_id' => $record->faculty_id, 'instructor' => $record->faculty->user?->name]);
            $record->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            FacultyAssignmentRequest::query()->where('course_offering_id', $record->course_offering_id)->where('status', 'pending')->whereKeyNot($record->id)->update(['status' => 'superseded', 'updated_at' => now()]);
            AuditLog::record($request->user(), 'school.faculty_assignment_approved', 'faculty_assignment_request', 'School Administrator approved a faculty assignment.', ['request_id' => $record->id, 'offering_id' => $record->course_offering_id, 'faculty_id' => $record->faculty_id]);

            return $record;
        });

        $record->faculty?->user?->notify(new SubjectActivityNotification([
            'title' => 'Teaching assignment approved', 'message' => 'Your assignment for '.$record->offering?->course?->code.' · '.$record->offering?->section.' has been approved.',
            'url' => '/faculty/classes/'.$record->course_offering_id, 'activity' => 'faculty_assignment',
        ]));
        $record->requester?->notify(new SubjectActivityNotification([
            'title' => 'Teaching assignment approved', 'message' => 'Your proposed instructor for '.$record->offering?->course?->code.' has been approved.',
            'url' => '/department/assignments', 'activity' => 'faculty_assignment',
        ]));
        foreach (User::query()->role(Role::Registrar->value)->get() as $registrar) {
            $registrar->notify(new SubjectActivityNotification([
                'title' => 'Section ready for enrollment setup', 'message' => 'Faculty assignment approved for '.$record->offering?->course?->code.' · '.$record->offering?->section.'. Review the section and open enrollment when ready.',
                'url' => '/admin/academic/course-offerings', 'activity' => 'faculty_assignment',
            ]));
        }

        return back()->with('success', 'Faculty assignment approved. The Registrar can now open enrollment for the section.');
    }

    public function reject(Request $request, int $assignment): RedirectResponse
    {
        abort_unless($request->user()->hasRole([Role::SuperAdministrator, Role::SchoolAdministrator]), 403);
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:2000']]);
        $record = DB::transaction(function () use ($request, $assignment, $data): FacultyAssignmentRequest {
            $record = FacultyAssignmentRequest::query()->with(['requester', 'offering.course'])->lockForUpdate()->findOrFail($assignment);
            abort_unless($record->status === 'pending', 409, 'This request has already been reviewed.');
            $record->update(['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null]);
            AuditLog::record($request->user(), 'school.faculty_assignment_rejected', 'faculty_assignment_request', 'School Administrator rejected a faculty assignment.', ['request_id' => $record->id, 'offering_id' => $record->course_offering_id]);

            return $record;
        });
        $record->requester?->notify(new SubjectActivityNotification([
            'title' => 'Faculty assignment returned', 'message' => 'The proposed assignment for '.$record->offering?->course?->code.' was not approved.'.(! empty($data['review_note']) ? ' '.$data['review_note'] : ''),
            'url' => '/department/assignments', 'activity' => 'faculty_assignment',
        ]));

        return back()->with('success', 'Assignment request returned to the Department Head.');
    }
}
