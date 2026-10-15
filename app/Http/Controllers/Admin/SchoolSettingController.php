<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Access\UpdateSchoolSetting;
use App\Enums\Role as CampusRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSchoolSettingRequest;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class SchoolSettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings', [
            'settings' => SchoolSetting::query()->findOrFail(1)->only(['registration_enabled', 'version']),
            'roles' => Role::query()->with('permissions')->orderBy('id')->get()->map(fn (Role $role): array => [
                'name' => CampusRole::tryFrom($role->name)?->label() ?? $role->name,
                'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            ]),
        ]);
    }

    public function update(UpdateSchoolSettingRequest $request, UpdateSchoolSetting $action): RedirectResponse
    {
        $action->handle($request->user(), $request->boolean('registration_enabled'), $request->integer('version'), $request->string('reason')->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Registration settings updated.']);

        return back();
    }
}
