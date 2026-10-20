<?php

namespace App\Http\Middleware;

use App\Models\SchoolSetting;
use App\Support\EmailVerification;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceAccountAccess
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('register', 'register.store')) {
            abort_unless(SchoolSetting::registrationEnabled(), 403, 'Public registration is disabled. Contact your school administrator.');
        }

        if ($request->user() && ! $request->user()->is_active) {
            return $this->reject($request);
        }

        if ($request->user() && $request->user()->studentApplication()->whereIn('status', ['pending', 'rejected'])->exists()
            && ! $request->routeIs('student.application-status', 'verification.*', 'logout', 'password.*')) {
            return redirect()->route('student.application-status');
        }

        if ($request->user() && $request->routeIs('verification.notice') && EmailVerification::bypassed()) {
            return redirect()->route('dashboard');
        }

        $response = $next($request);

        // Also enforce account state for passkey and pending MFA login completion.
        if ($request->user() && ! $request->user()->fresh()?->is_active) {
            return $this->reject($request);
        }

        return $response;
    }

    private function reject(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => 'Your account is inactive. Contact your school administrator.']);
    }
}
