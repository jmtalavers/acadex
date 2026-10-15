<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        foreach (Role::cases() as $role) {
            if ($request->user()->hasRole($role)) {
                return redirect($role->home());
            }
        }

        abort(403, 'No portal role is assigned. Contact your school administrator.');
    }
}
