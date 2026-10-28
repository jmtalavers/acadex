<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AccountingReceiptManagementController;
use App\Http\Controllers\Admin\AcademicResourceController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BrandingController;
use App\Http\Controllers\Admin\CampusAnnouncementController;
use App\Http\Controllers\Admin\CapybaraXpController;
use App\Http\Controllers\Admin\RegistrarStudentEnrollmentController;
use App\Http\Controllers\Admin\SchoolSettingController;
use App\Http\Controllers\Admin\StudentMigrationController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\AttendanceCorrectionController;
use App\Http\Controllers\AttendanceQrController;
use App\Http\Controllers\CampusAnnouncementImageController;
use App\Http\Controllers\CourseAnnouncementImageController;
use App\Http\Controllers\CourseAnnouncementReactionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentAssignmentController;
use App\Http\Controllers\FacultyAssignmentApprovalController;
use App\Http\Controllers\FacultyAttendanceController;
use App\Http\Controllers\FacultyClassController;
use App\Http\Controllers\FacultyXpAwardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficialReceiptController;
use App\Http\Controllers\PrivateMessagingController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\RegistrarGradeSubmissionController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\StudentApplicationController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\StudentCapybaraWorldController;
use App\Http\Controllers\StudentClassmateController;
use App\Http\Controllers\StudentCourseRegistrationController;
use App\Http\Controllers\StudentFinanceController;
use App\Http\Controllers\StudentGenderController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\StudentSubjectController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');
Route::get('branding/logo', [BrandingController::class, 'logo'])->name('branding.logo.show');
Route::get('branding/landing-assets/{asset}', [BrandingController::class, 'landingAsset'])->name('branding.landing-assets.show');

Route::middleware('auth')->group(function (): void {
    Route::get('student/application-status', [StudentApplicationController::class, 'status'])->name('student.application-status');
    Route::get('password/change', [SecurityController::class, 'forceChange'])->name('password.change');
    Route::put('password/change', [SecurityController::class, 'updateForcedPassword'])->middleware('throttle:6,1')->name('password.change.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('course-announcement-images/{image}', [CourseAnnouncementImageController::class, 'show'])->name('course-announcement-images.show');
    Route::get('campus-announcement-images/{image}', [CampusAnnouncementImageController::class, 'show'])->name('campus-announcement-images.show');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('student/finance', StudentFinanceController::class)->middleware('can:student-portal.view')->name('student.finance');
    Route::get('accounting/ledger', [AccountingController::class, 'index'])->middleware('can:accounting.view')->name('accounting.ledger');
    Route::get('accounting/receipt-management', AccountingReceiptManagementController::class)->middleware('can:accounting.view')->name('accounting.receipt-management');
    Route::post('accounting/receipt-booklets', [AccountingController::class, 'storeReceiptBooklet'])->middleware(['can:accounting.view', 'throttle:20,1'])->name('accounting.receipt-booklets.store');
    Route::patch('accounting/receipt-booklets/{booklet}/close', [AccountingController::class, 'closeReceiptBooklet'])->middleware(['can:accounting.view', 'throttle:20,1'])->name('accounting.receipt-booklets.close');
    Route::post('accounting/fees', [AccountingController::class, 'storeFee'])->middleware(['can:accounting.view', 'throttle:20,1'])->name('accounting.fees.store');
    Route::put('accounting/fees/{fee}', [AccountingController::class, 'updateFee'])->middleware(['can:accounting.view', 'throttle:20,1'])->name('accounting.fees.update');
    Route::patch('accounting/fees/{fee}', [AccountingController::class, 'toggleFee'])->middleware(['can:accounting.view', 'throttle:20,1'])->name('accounting.fees.toggle');
    Route::post('accounting/charges', [AccountingController::class, 'storeCharge'])->middleware(['can:accounting.view', 'throttle:30,1'])->name('accounting.charges.store');
    Route::post('accounting/charges/bulk', [AccountingController::class, 'storeBulkCharge'])->middleware(['can:accounting.view', 'throttle:10,1'])->name('accounting.charges.bulk');
    Route::post('accounting/charges/{charge}/payments', [AccountingController::class, 'storePayment'])->middleware(['can:accounting.view', 'throttle:30,1'])->name('accounting.payments.store');
    Route::patch('accounting/payments/{payment}/cancel', [AccountingController::class, 'cancelPayment'])->middleware(['can:accounting.view', 'throttle:20,1'])->name('accounting.payments.cancel');
    Route::delete('accounting/payments/{payment}', [AccountingController::class, 'deletePayment'])->middleware(['can:accounting.view', 'throttle:20,1'])->name('accounting.payments.delete');
    Route::get('accounting/receipts/{payment}', OfficialReceiptController::class)->name('accounting.receipts.show');
    Route::get('registrar/student-applications', [StudentApplicationController::class, 'index'])->middleware('can:student-applications.manage')->name('registrar.student-applications.index');
    Route::post('registrar/student-applications/{application}/approve', [StudentApplicationController::class, 'approve'])->middleware(['can:student-applications.manage', 'throttle:20,1'])->name('registrar.student-applications.approve');
    Route::post('registrar/student-applications/{application}/reject', [StudentApplicationController::class, 'reject'])->middleware(['can:student-applications.manage', 'throttle:20,1'])->name('registrar.student-applications.reject');
    Route::get('registrar/grade-submissions', [RegistrarGradeSubmissionController::class, 'index'])->middleware('can:grades.review')->name('registrar.grade-submissions.index');
    Route::post('registrar/grade-submissions/{offering}/approve', [RegistrarGradeSubmissionController::class, 'approve'])->middleware(['can:grades.review', 'throttle:20,1'])->name('registrar.grade-submissions.approve');
    Route::post('registrar/grade-submissions/{offering}/return', [RegistrarGradeSubmissionController::class, 'returnToFaculty'])->middleware(['can:grades.review', 'throttle:20,1'])->name('registrar.grade-submissions.return');
    Route::post('registrar/grade-submissions/{offering}/publish', [RegistrarGradeSubmissionController::class, 'publish'])->middleware(['can:grades.review', 'throttle:20,1'])->name('registrar.grade-submissions.publish');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('messages', [PrivateMessagingController::class, 'index'])->name('messages.index');
    Route::get('messages/widget', [PrivateMessagingController::class, 'widget'])->name('messages.widget');
    Route::get('messages/users/{user}/photo', [ProfilePhotoController::class, 'showConversationParticipant'])->name('messages.photo.show');
    Route::post('messages', [PrivateMessagingController::class, 'start'])->middleware('throttle:30,1')->name('messages.start');
    Route::post('messages/{conversation}', [PrivateMessagingController::class, 'send'])->middleware('throttle:30,1')->name('messages.send');

    foreach (['admin', 'registrar', 'accounting', 'department', 'faculty'] as $portal) {
        Route::get($portal, WorkspaceController::class)
            ->defaults('portal', $portal)
            ->middleware('can:'.$portal.'.view')
            ->name($portal.'.dashboard');
    }

    Route::get('admin/users', [UserAccessController::class, 'index'])
        ->middleware('can:users.manage')
        ->name('admin.users');

    Route::get('admin/announcements', [CampusAnnouncementController::class, 'index'])->middleware('can:campus-announcements.manage')->name('admin.announcements.index');
    Route::post('admin/announcements', [CampusAnnouncementController::class, 'store'])->middleware(['can:campus-announcements.manage', 'throttle:10,1'])->name('admin.announcements.store');
    Route::put('admin/announcements/{announcement}', [CampusAnnouncementController::class, 'update'])->middleware(['can:campus-announcements.manage', 'throttle:10,1'])->name('admin.announcements.update');
    Route::delete('admin/announcements/{announcement}', [CampusAnnouncementController::class, 'destroy'])->middleware(['can:campus-announcements.manage', 'throttle:10,1'])->name('admin.announcements.destroy');

    Route::post('admin/users', [UserAccessController::class, 'store'])
        ->middleware(['can:users.create', 'password.confirm', 'throttle:10,1'])
        ->name('admin.users.store');

    Route::put('admin/users/{user}/access', [UserAccessController::class, 'update'])
        ->middleware(['can:users.manage', 'password.confirm', 'throttle:30,1'])
        ->name('admin.users.access');

    Route::get('admin/settings', [SchoolSettingController::class, 'edit'])
        ->middleware('can:settings.manage')
        ->name('admin.settings');

    Route::put('admin/settings', [SchoolSettingController::class, 'update'])
        ->middleware(['can:settings.manage', 'password.confirm', 'throttle:10,1'])
        ->name('admin.settings.update');

    Route::get('admin/branding', [BrandingController::class, 'edit'])
        ->middleware('can:system-branding.manage')
        ->name('admin.branding.edit');
    Route::put('admin/branding', [BrandingController::class, 'update'])
        ->middleware(['can:system-branding.manage', 'throttle:10,1'])
        ->name('admin.branding.update');
    Route::put('admin/branding/reset', [BrandingController::class, 'reset'])
        ->middleware(['can:system-branding.manage', 'throttle:10,1'])
        ->name('admin.branding.reset');

    Route::get('admin/faculty-assignments', [FacultyAssignmentApprovalController::class, 'index'])
        ->middleware('can:users.manage')->name('admin.faculty-assignments.index');
    Route::post('admin/faculty-assignments/{assignment}/approve', [FacultyAssignmentApprovalController::class, 'approve'])
        ->middleware(['can:users.manage', 'throttle:30,1'])->name('admin.faculty-assignments.approve');
    Route::post('admin/faculty-assignments/{assignment}/reject', [FacultyAssignmentApprovalController::class, 'reject'])
        ->middleware(['can:users.manage', 'throttle:30,1'])->name('admin.faculty-assignments.reject');
    Route::get('department/assignments', [DepartmentAssignmentController::class, 'index'])->middleware('can:department.view')->name('department.assignments');
    Route::post('department/assignments/{offering}', [DepartmentAssignmentController::class, 'store'])->middleware(['can:department.view', 'throttle:30,1'])->name('department.assignments.store');

    Route::get('admin/audit', AuditLogController::class)
        ->middleware('can:audit.view')
        ->name('admin.audit');

    Route::prefix('admin/academic')->name('admin.academic.')->middleware('can:academic.manage')->group(function (): void {
        Route::get('/', [AcademicResourceController::class, 'catalog'])->name('catalog');
        Route::get('students/{student}/sections', [RegistrarStudentEnrollmentController::class, 'show'])->name('students.sections');
        Route::post('students/{student}/sections', [RegistrarStudentEnrollmentController::class, 'store'])->middleware('throttle:30,1')->name('students.sections.assign');
        Route::post('students/{student}/subjects', [RegistrarStudentEnrollmentController::class, 'assignSubjects'])->middleware('throttle:30,1')->name('students.subjects.assign');
        Route::get('students/template', [StudentMigrationController::class, 'template'])->name('students.template');
        Route::get('students/export', [StudentMigrationController::class, 'export'])->name('students.export');
        Route::post('students/import', [StudentMigrationController::class, 'import'])->middleware('throttle:5,1')->name('students.import');
        Route::get('{resource}', [AcademicResourceController::class, 'index'])->name('index');
        Route::post('{resource}', [AcademicResourceController::class, 'store'])->name('store');
        Route::put('{resource}/{record}', [AcademicResourceController::class, 'update'])->name('update');
        Route::delete('{resource}/{record}', [AcademicResourceController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:faculty.view')->prefix('faculty/classes')->name('faculty.classes.')->group(function (): void {
        Route::get('/', [FacultyClassController::class, 'index'])->name('index');
        Route::get('{offering}', [FacultyClassController::class, 'show'])->name('show');
        Route::put('{offering}/grades', [FacultyClassController::class, 'saveGrades'])->middleware('throttle:20,1')->name('grades.save');
        Route::post('{offering}/grades/submit', [FacultyClassController::class, 'submitGrades'])->middleware('throttle:10,1')->name('grades.submit');
        Route::post('{offering}/announcements', [FacultyClassController::class, 'announcement'])->name('announcements.store');
        Route::put('{offering}/announcements/{announcement}', [FacultyClassController::class, 'updateAnnouncement'])->name('announcements.update');
        Route::post('{offering}/comments/{comment}/reply', [FacultyClassController::class, 'reply'])->middleware('throttle:30,1')->name('comments.reply');
        Route::post('{offering}/attendance', [FacultyAttendanceController::class, 'store'])->middleware('throttle:30,1')->name('attendance.store');
        Route::post('{offering}/attendance/qr', [AttendanceQrController::class, 'start'])->middleware('throttle:10,1')->name('attendance.qr.start');
        Route::get('{offering}/attendance/qr', [AttendanceQrController::class, 'challenge'])->middleware('throttle:120,1')->name('attendance.qr.challenge');
        Route::delete('{offering}/attendance/qr', [AttendanceQrController::class, 'close'])->middleware('throttle:10,1')->name('attendance.qr.close');
        Route::post('{offering}/attendance/qr-checkins', [AttendanceQrController::class, 'scanStudent'])->middleware('throttle:120,1')->name('attendance.qr.scan');
        Route::patch('{offering}/attendance-corrections/{correction}', [AttendanceCorrectionController::class, 'review'])->middleware('throttle:30,1')->name('attendance-corrections.review');
    });
    Route::get('faculty/grades', [FacultyClassController::class, 'gradebook'])
        ->middleware('can:faculty.view')->name('faculty.grades');
    Route::middleware('can:faculty.view')->prefix('faculty/xp-awards')->name('faculty.xp-awards.')->group(function (): void {
        Route::get('/', [FacultyXpAwardController::class, 'index'])->name('index');
        Route::post('/', [FacultyXpAwardController::class, 'store'])->middleware('throttle:20,1')->name('store');
    });

    Route::middleware('can:users.manage')->prefix('admin/capybara-xp')->name('admin.capybara-xp.')->group(function (): void {
        Route::get('/', [CapybaraXpController::class, 'index'])->name('index');
        Route::post('{transaction}/reverse', [CapybaraXpController::class, 'reverse'])->middleware('throttle:20,1')->name('reverse');
    });
});

// Student Portal
Route::middleware(['auth', 'verified', 'can:student-portal.view'])->group(function () {
    Route::get('student', StudentPortalController::class)->name('student.dashboard');
    Route::get('student/courses', [StudentCourseRegistrationController::class, 'index'])->name('student.courses');
    Route::get('student/profile', StudentPortalController::class)->name('student.profile');
    Route::patch('student/profile/gender', StudentGenderController::class)->middleware('throttle:10,1')->name('student.profile.gender');
    Route::get('student/subjects', StudentPortalController::class)->name('student.subjects');
    Route::get('student/subjects/{offering}', [StudentSubjectController::class, 'show'])->name('student.subjects.show');
    Route::post('student/attendance/{record}/correction-requests', [AttendanceCorrectionController::class, 'store'])->middleware('throttle:10,1')->name('student.attendance-corrections.store');
    Route::get('student/classmates', StudentClassmateController::class)->name('student.classmates');
    Route::get('student/capybara-world', [StudentCapybaraWorldController::class, 'index'])->name('student.capybara-world');
    Route::post('student/capybara-world/actions', [StudentCapybaraWorldController::class, 'action'])->middleware('throttle:90,1')->name('student.capybara-world.actions');
    Route::patch('student/capybara-world/preferences', [StudentCapybaraWorldController::class, 'preferences'])->middleware('throttle:20,1')->name('student.capybara-world.preferences');
    Route::get('student/attendance', StudentAttendanceController::class)->name('student.attendance');
    Route::get('student/attendance/open-sessions', [StudentAttendanceController::class, 'openQrSessions'])->middleware('throttle:60,1')->name('student.attendance.open-sessions');
    Route::post('student/subjects/{offering}/attendance/check-in', [AttendanceQrController::class, 'selfCheckIn'])->middleware('throttle:10,1')->name('student.attendance.self-check-in');
    Route::get('student/classmates/{student}/photo', [ProfilePhotoController::class, 'showClassmate'])->name('student.classmates.photo');
    Route::post('student/announcements/{announcement}/comments', [StudentSubjectController::class, 'comment'])->middleware('throttle:30,1')->name('student.announcements.comments.store');
    Route::post('student/announcements/{announcement}/reaction', [CourseAnnouncementReactionController::class, 'toggle'])->middleware('throttle:60,1')->name('student.announcements.reaction');
    Route::delete('student/comments/{comment}', [StudentSubjectController::class, 'deleteComment'])->name('student.comments.destroy');
    Route::get('student/grades', StudentPortalController::class)->name('student.grades');
    Route::get('student/announcements', StudentPortalController::class)->name('student.announcements');
});

require __DIR__.'/settings.php';
