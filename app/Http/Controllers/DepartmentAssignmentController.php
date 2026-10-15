<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FacultyAssignmentRequest;
use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentAssignmentController extends Controller
{
    public function index(Request $request): Response
    {
        $departments = Department::query()->where('head_user_id', $request->user()->id)->with(['faculties.user'])->orderBy('code')->get();
        if ($departments->isEmpty()) {
            return Inertia::render('department/assignments', ['departments' => []]);
        }

        return Inertia::render('department/assignments', [
            'departments' => $departments->map(function (Department $department): array {
                $offerings = CourseOffering::query()->with(['course', 'academicTerm', 'faculty.user', 'facultyAssignmentRequests' => fn ($query) => $query->where('status', 'pending')->with(['faculty.user', 'requester'])])
                    ->whereHas('course', fn ($query) => $query->where('department_id', $department->id))
                    ->orderByDesc('academic_term_id')->orderBy('course_id')->orderBy('section')->get();
                $faculty = $department->faculties->where('employment_status', 'active')->sortBy('employee_number')->values();

                return [
                    'id' => $department->id, 'name' => $department->name, 'code' => $department->code,
                    'faculty' => $faculty->map(fn (Faculty $teacher): array => ['id' => $teacher->id, 'name' => $teacher->user->name, 'employee_number' => $teacher->employee_number])->all(),
                    'offerings' => $offerings->map(function (CourseOffering $offering) use ($faculty): array {
                        $pending = $offering->facultyAssignmentRequests->first();
                        $loads = DB::table('course_offerings')->join('courses', 'courses.id', '=', 'course_offerings.course_id')
                            ->whereIn('course_offerings.faculty_id', $faculty->pluck('id'))->where('course_offerings.academic_term_id', $offering->academic_term_id)
                            ->groupBy('course_offerings.faculty_id')->selectRaw('course_offerings.faculty_id, SUM(courses.total_units) as total_units')->pluck('total_units', 'faculty_id');
                        if ($offering->faculty_id !== null) {
                            $loads[$offering->faculty_id] = max(0, (float) ($loads[$offering->faculty_id] ?? 0) - (float) $offering->course->total_units);
                        }

                        return [
                            'id' => $offering->id, 'course' => $offering->course?->code.' - '.$offering->course?->title,
                            'section' => $offering->section, 'term' => $offering->academicTerm?->name,
                            'units' => (float) $offering->course->total_units, 'currentFaculty' => $offering->faculty?->user?->name,
                            'loadByFaculty' => $loads->all(),
                            'pending' => $pending === null ? null : ['name' => $pending->faculty?->user?->name, 'requested_at' => $pending->created_at?->timezone('Asia/Manila')->format('M j, Y - g:i A')],
                        ];
                    })->all(),
                ];
            })->all(),
        ]);
    }

    public function store(Request $request, int $offering): RedirectResponse
    {
        $assignedDepartments = Department::query()->where('head_user_id', $request->user()->id);
        $validatedDepartmentId = $request->validate([
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('head_user_id', $request->user()->id)],
        ])['department_id'] ?? null;
        $department = $validatedDepartmentId === null
            ? (clone $assignedDepartments)->orderBy('code')->firstOrFail()
            : (clone $assignedDepartments)->whereKey($validatedDepartmentId)->firstOrFail();
        $class = CourseOffering::query()->with('course')->whereHas('course', fn ($query) => $query->where('department_id', $department->id))->findOrFail($offering);
        $data = $request->validate([
            'faculty_id' => ['required', 'integer', Rule::exists('faculties', 'id')->where('department_id', $department->id)->where('employment_status', 'active')],
            'request_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $class, $data): void {
            $lockedClass = CourseOffering::query()->lockForUpdate()->findOrFail($class->id);
            FacultyAssignmentRequest::query()->where('course_offering_id', $lockedClass->id)->where('status', 'pending')->update(['status' => 'superseded', 'updated_at' => now()]);
            $assignment = FacultyAssignmentRequest::query()->create([
                'course_offering_id' => $lockedClass->id, 'faculty_id' => $data['faculty_id'],
                'requested_by' => $request->user()->id, 'status' => 'pending', 'request_note' => $data['request_note'] ?? null,
            ]);
            AuditLog::record($request->user(), 'department.faculty_assignment_proposed', 'faculty_assignment_request', 'Department Head proposed a faculty assignment for approval.', ['request_id' => $assignment->id, 'offering_id' => $lockedClass->id, 'faculty_id' => $assignment->faculty_id]);
        });

        foreach (User::query()->role(['super_administrator', 'school_administrator'])->get() as $administrator) {
            $administrator->notify(new SubjectActivityNotification([
                'title' => 'Faculty assignment needs approval',
                'message' => $request->user()->name.' proposed an instructor for '.$class->course?->code.' · '.$class->section.'.',
                'url' => '/admin/faculty-assignments', 'activity' => 'faculty_assignment',
            ]));
        }

        return back()->with('success', 'Faculty assignment submitted to the School Administrator for approval.');
    }
}
