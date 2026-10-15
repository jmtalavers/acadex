<?php

namespace App\Http\Middleware;

use App\Support\EmailVerification;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerifiedUnlessLocal
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, ?string $redirectToRoute = null): mixed
    {
        if ($request->user() && EmailVerification::bypassed()) {
            return $next($request);
        }

        return app(EnsureEmailIsVerified::class)->handle($request, $next, $redirectToRoute);
    }
}
