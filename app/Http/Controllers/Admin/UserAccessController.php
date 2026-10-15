<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Access\UpdateUserAccess;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserAccessRequest;
use App\Models\AuditLog;
use App\Models\Curriculum;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserAccessController extends Controller
{
    public function index(Request $request): Response
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', Rule::enum(Role::class)]]);
        $search = $request->string('search')->trim()->toString();
        $role = $request->string('role')->toString();
        $users = User::query()->with('roles')->select(['id', 'name', 'email', 'is_active', 'access_version', 'email_verified_at'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%')))
            ->when($role !== '', fn ($query) => $query->role($role))
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                'is_active' => $user->is_active, 'verified' => $user->hasVerifiedEmail(),
                'roles' => $user->roleNames(), 'version' => $user->access_version,
                'can_edit' => $request->user()->can('user-access.update', $user),
            ]);

        return Inertia::render('admin/users', [
            'users' => $users, 'filters' => ['search' => $search, 'role' => $role],
            'canCreate' => $request->user()->can('users.create'),
            'roles' => array_map(fn (Role $role): array => [
                'value' => $role->value, 'label' => $role->label(),
                'assignable' => $request->user()->hasRole(Role::SuperAdministrator) || ! $role->isAdministrator(),
            ], Role::cases()),
            'programs' => Program::query()->orderBy('code')->get(['id', 'code', 'name'])->map(fn (Program $program): array => ['id' => $program->id, 'code' => $program->code, 'name' => $program->name])->all(),
            'curricula' => Curriculum::query()->orderBy('code')->get(['id', 'program_id', 'code', 'name', 'status'])->map(fn (Curriculum $curriculum): array => ['id' => $curriculum->id, 'program_id' => $curriculum->program_id, 'code' => $curriculum->code, 'name' => $curriculum->name, 'status' => $curriculum->status])->all(),
            'departments' => Department::query()->orderBy('code')->get(['id', 'head_user_id', 'code', 'name'])->map(fn (Department $department): array => ['id' => $department->id, 'code' => $department->code, 'name' => $department->name, 'has_head' => $department->head_user_id !== null])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
            'student_number' => ['required_if:role,student', 'nullable', 'string', 'max:50', Rule::unique('students', 'student_number')],
            'program_id' => ['required_if:role,student', 'nullable', 'integer', 'exists:programs,id'],
            'curriculum_id' => ['nullable', 'integer', 'exists:curricula,id'],
            'year_level' => ['required_if:role,student', 'nullable', 'integer', 'between:1,10'],
            'admission_date' => ['nullable', 'date'],
            'department_id' => ['required_if:role,faculty,department_head', 'nullable', 'integer', 'exists:departments,id'],
            'employee_number' => ['required_if:role,faculty', 'nullable', 'string', 'max:50', Rule::unique('faculties', 'employee_number')],
            'employment_status' => ['required_if:role,faculty', 'nullable', Rule::in(['active', 'on_leave', 'resigned', 'retired'])],
        ]);

        $role = Role::from($data['role']);
        if ($role === Role::Student && ! empty($data['curriculum_id'])) {
            $curriculum = Curriculum::query()->findOrFail($data['curriculum_id']);
            if ((int) $curriculum->program_id !== (int) $data['program_id']) {
                throw ValidationException::withMessages(['curriculum_id' => 'The selected curriculum must belong to the selected program.']);
            }
        }
        $user = DB::transaction(function () use ($data, $role, $request): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'must_change_password' => true,
            ]);
            $user->syncRoles([$role->value]);

            if ($role === Role::Student) {
                Student::query()->create([
                    'user_id' => $user->id,
                    'program_id' => $data['program_id'],
                    'curriculum_id' => $data['curriculum_id'] ?? null,
                    'student_number' => $data['student_number'],
                    'admission_date' => $data['admission_date'] ?? null,
                    'year_level' => $data['year_level'],
                    'status' => 'active',
                ]);
            } elseif ($role === Role::Faculty) {
                Faculty::query()->create([
                    'user_id' => $user->id,
                    'department_id' => $data['department_id'],
                    'employee_number' => $data['employee_number'],
                    'employment_status' => $data['employment_status'],
                ]);
            } elseif ($role === Role::DepartmentHead) {
                $department = Department::query()->lockForUpdate()->findOrFail($data['department_id']);
                if ($department->head_user_id !== null) {
                    throw ValidationException::withMessages(['department_id' => 'This department already has an assigned Department Head.']);
                }
                $department->update(['head_user_id' => $user->id]);
            }

            AuditLog::record($request->user(), 'user.account.created', 'user:'.$user->id, 'Super Administrator created a role account.', ['role' => $role->value]);

            return $user;
        });

        $user->sendEmailVerificationNotification();
        Inertia::flash('toast', ['type' => 'success', 'message' => $role->label().' account created. They must verify their email and change the temporary password at first login.']);

        return back();
    }

    public function update(UpdateUserAccessRequest $request, User $user, UpdateUserAccess $action): RedirectResponse
    {
        /** @var list<string> $roles */
        $roles = $request->validated('roles');
        $action->handle($request->user(), $user, $roles, $request->boolean('is_active'), $request->integer('version'), $request->string('reason')->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Account access updated.']);

        return back();
    }
}
