<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\CampusAnnouncement;
use App\Models\CampusAnnouncementImage;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\FacultyAssignmentRequest;
use App\Models\Program;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\StudentApplication;
use App\Models\StudentCharge;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $termId = AcademicTerm::query()->where('is_current', true)->where('status', 'active')->value('id');
        $applications = StudentApplication::query()->where('status', 'pending')->count();
        $submittedGrades = CourseOffering::query()->where('grade_submission_status', 'submitted')->count();
        $unassignedOfferings = $termId === null ? 0 : CourseOffering::query()->where('academic_term_id', $termId)->whereNull('faculty_id')->count();
        $balanceQuery = "COALESCE(SUM(student_charges.amount - COALESCE((SELECT SUM(amount) FROM student_payments WHERE student_payments.student_charge_id = student_charges.id AND student_payments.status = 'issued'), 0)), 0)";
        $accountingBalance = (float) DB::table('student_charges')->selectRaw($balanceQuery.' as total')->value('total');
        $overdueBalance = (float) DB::table('student_charges')->whereNotNull('due_on')->whereDate('due_on', '<', today())->selectRaw($balanceQuery.' as total')->value('total');
        $quickViews = match ($request->route('portal')) {
            'admin' => $user->hasRole(Role::SuperAdministrator) ? [
                ['title' => 'User accounts', 'value' => User::query()->count(), 'description' => 'Accounts across all roles', 'icon' => 'users'],
                ['title' => 'Active students', 'value' => Student::query()->where('status', 'active')->count(), 'description' => 'Linked student records', 'icon' => 'graduation'],
                ['title' => 'Programs', 'value' => Program::query()->where('status', 'active')->count(), 'description' => 'Currently offered programs', 'icon' => 'book'],
                ['title' => 'Pending applications', 'value' => $applications, 'description' => 'Awaiting Registrar review', 'icon' => 'clipboard'],
            ] : [
                ['title' => 'Pending applications', 'value' => $applications, 'description' => 'Awaiting Registrar review', 'icon' => 'clipboard'],
                ['title' => 'Faculty proposals', 'value' => FacultyAssignmentRequest::query()->where('status', 'pending')->count(), 'description' => 'Awaiting school approval', 'icon' => 'users'],
                ['title' => 'Grade sheets', 'value' => $submittedGrades, 'description' => 'Waiting for Registrar review', 'icon' => 'graduation'],
                ['title' => 'Unassigned sections', 'value' => $unassignedOfferings, 'description' => 'Current term, no faculty assigned', 'icon' => 'book'],
            ],
            'registrar' => [
                ['title' => 'Active students', 'value' => Student::query()->where('status', 'active')->count(), 'description' => 'Official student records', 'icon' => 'graduation'],
                ['title' => 'Pending applications', 'value' => $applications, 'description' => 'Ready for review', 'icon' => 'clipboard'],
                ['title' => 'Current enrollments', 'value' => $termId === null ? 0 : Enrollment::query()->whereIn('status', ['enrolled', 'completed'])->whereHas('offering', fn ($query) => $query->where('academic_term_id', $termId))->count(), 'description' => 'Enrollment records this term', 'icon' => 'book'],
                ['title' => 'Unassigned sections', 'value' => $unassignedOfferings, 'description' => 'Current term, no faculty assigned', 'icon' => 'users'],
                ['title' => 'Grade sheets to review', 'value' => $submittedGrades, 'description' => 'Forwarded by faculty', 'icon' => 'clipboard'],
            ],
            'accounting' => [
                ['title' => 'Outstanding balance', 'value' => 'PHP '.number_format($accountingBalance, 2), 'description' => 'Across all student ledgers', 'icon' => 'clipboard'],
                ['title' => 'Overdue balance', 'value' => 'PHP '.number_format($overdueBalance, 2), 'description' => 'Charges past their due date', 'icon' => 'clipboard'],
                ['title' => 'Collected this month', 'value' => 'PHP '.number_format((float) StudentPayment::query()->where('status', 'issued')->whereBetween('received_on', [now()->startOfMonth()->toDateString(), today()->toDateString()])->sum('amount'), 2), 'description' => 'Payments recorded this month', 'icon' => 'book'],
                ['title' => 'Open student bills', 'value' => StudentCharge::query()->whereRaw("amount > (SELECT COALESCE(SUM(amount), 0) FROM student_payments WHERE student_payments.student_charge_id = student_charges.id AND student_payments.status = 'issued')")->count(), 'description' => 'Unpaid or partly paid charges', 'icon' => 'users'],
            ],
            'department' => $this->departmentViews($user, $termId),
            'faculty' => $this->facultyViews($user, $termId),
            default => [],
        };
        $quickLinks = match ($request->route('portal')) {
            'admin' => $user->hasRole(Role::SuperAdministrator) ? [
                ['title' => 'User management', 'description' => 'Create accounts and manage access', 'href' => '/admin/users'],
                ['title' => 'Academic setup', 'description' => 'Manage programs, courses, and sections', 'href' => '/admin/academic'],
                ['title' => 'School settings', 'description' => 'Configure registration and school rules', 'href' => '/admin/settings'],
                ['title' => 'Branding & CMS', 'description' => 'Update Acadex identity and landing page', 'href' => '/admin/branding'],
            ] : [
                ['title' => 'Student applications', 'description' => 'Review applicant records', 'href' => '/registrar/student-applications'],
                ['title' => 'Faculty assignment approvals', 'description' => 'Review department proposals', 'href' => '/admin/faculty-assignments'],
                ['title' => 'Grade submissions', 'description' => 'Review faculty grade sheets', 'href' => '/registrar/grade-submissions'],
                ['title' => 'Academic setup', 'description' => 'Oversee academic records', 'href' => '/admin/academic'],
            ],
            'registrar' => [
                ['title' => 'Student applications', 'description' => 'Approve and create student records', 'href' => '/registrar/student-applications'],
                ['title' => 'Academic setup', 'description' => 'Assign students to sections and subjects', 'href' => '/admin/academic'],
                ['title' => 'Grade submissions', 'description' => 'Approve and publish grades', 'href' => '/registrar/grade-submissions'],
            ],
            'accounting' => [
                ['title' => 'Open finance ledger', 'description' => 'Manage fees, student bills, and payments', 'href' => '/accounting/ledger'],
            ],
            'department' => [
                ['title' => 'Teaching assignments', 'description' => 'Review loads across your departments', 'href' => '/department/assignments'],
            ],
            'faculty' => [
                ['title' => 'My classes', 'description' => 'Open assigned subjects and class activity', 'href' => '/faculty/classes'],
                ['title' => 'Grading', 'description' => 'Complete and forward subject grade sheets', 'href' => '/faculty/grades'],
            ],
            default => [],
        };

        return Inertia::render('workspace', [
            'portal' => $request->route('portal'),
            'quickViews' => $quickViews,
            'quickLinks' => $quickLinks,
            'financeNotice' => null,
            'registrationEnabled' => $request->user()->can('settings.manage') ? SchoolSetting::registrationEnabled() : null,
            'announcements' => CampusAnnouncement::query()->with('images')->whereNotNull('published_at')->where('published_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByDesc('published_at')->limit(5)->get()->map(fn (CampusAnnouncement $post): array => [
                    'id' => $post->id, 'title' => $post->title, 'body' => $post->body, 'category' => $post->category,
                    'images' => $post->images->map(fn (CampusAnnouncementImage $image): array => ['id' => $image->id, 'url' => route('campus-announcement-images.show', $image), 'alt' => $image->alt_text ?? $post->title])->all(),
                ]),
        ]);
    }

    private function departmentViews(User $user, ?int $termId): array
    {
        $departmentIds = Department::query()->where('head_user_id', $user->id)->pluck('id');
        $offerings = CourseOffering::query()->whereHas('course', fn ($query) => $query->whereIn('department_id', $departmentIds));

        return [
            ['title' => 'Departments', 'value' => $departmentIds->count(), 'description' => 'Under your responsibility', 'icon' => 'school'],
            ['title' => 'Current teaching assignments', 'value' => $termId === null ? 0 : (clone $offerings)->where('academic_term_id', $termId)->whereNotNull('faculty_id')->count(), 'description' => 'Sections with faculty assigned', 'icon' => 'book'],
            ['title' => 'Unassigned sections', 'value' => $termId === null ? 0 : (clone $offerings)->where('academic_term_id', $termId)->whereNull('faculty_id')->count(), 'description' => 'Need a faculty proposal', 'icon' => 'users'],
            ['title' => 'Proposals awaiting approval', 'value' => FacultyAssignmentRequest::query()->where('requested_by', $user->id)->where('status', 'pending')->count(), 'description' => 'Sent to the School Administrator', 'icon' => 'clipboard'],
        ];
    }

    private function facultyViews(User $user, ?int $termId): array
    {
        $facultyId = Faculty::query()->where('user_id', $user->id)->value('id');
        $offerings = CourseOffering::query()->where('faculty_id', $facultyId);

        return [
            ['title' => 'Assigned subjects', 'value' => $facultyId === null || $termId === null ? 0 : (clone $offerings)->where('academic_term_id', $termId)->count(), 'description' => 'Your current term teaching load', 'icon' => 'book'],
            ['title' => 'Current class enrollments', 'value' => $facultyId === null || $termId === null ? 0 : Enrollment::query()->where('status', 'enrolled')->whereHas('offering', fn ($query) => $query->where('faculty_id', $facultyId)->where('academic_term_id', $termId))->count(), 'description' => 'Students across your classes', 'icon' => 'graduation'],
            ['title' => 'Grade sheets to finish', 'value' => $facultyId === null || $termId === null ? 0 : (clone $offerings)->where('academic_term_id', $termId)->whereIn('grade_submission_status', ['draft', 'returned'])->count(), 'description' => 'Draft or returned for correction', 'icon' => 'clipboard'],
        ];
    }
}
