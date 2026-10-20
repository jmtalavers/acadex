<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CoursePrerequisite;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Policies\AcademicRecordPolicy;
use App\Policies\UserAccessPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('user-access.update', [UserAccessPolicy::class, 'update']);
        Gate::define('users.create', fn (User $user): bool => $user->hasRole(Role::SuperAdministrator));
        Gate::define('system-branding.manage', fn (User $user): bool => $user->hasRole(Role::SuperAdministrator));
        Gate::define('campus-announcements.manage', fn (User $user): bool => $user->hasPermission('users.manage'));
        Gate::define('student-applications.manage', fn (User $user): bool => $user->hasAnyRole([Role::Registrar, Role::SchoolAdministrator]));
        Gate::define('grades.review', fn (User $user): bool => $user->hasAnyRole([Role::Registrar, Role::SchoolAdministrator]));
        foreach ([AcademicYear::class, AcademicTerm::class, College::class, Department::class, Program::class, Section::class, Course::class, CourseOffering::class, CoursePrerequisite::class, Curriculum::class, CurriculumCourse::class, Student::class, Faculty::class] as $model) {
            Gate::policy($model, AcademicRecordPolicy::class);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
