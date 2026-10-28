<?php

use App\Http\Middleware\EnforceAccountAccess;
use App\Http\Middleware\EnforcePasswordChange;
use App\Http\Middleware\EnsureEmailVerifiedUnlessLocal;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['verified' => EnsureEmailVerifiedUnlessLocal::class]);
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            EnforceAccountAccess::class,
            EnforcePasswordChange::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $exception, Request $request): Response {
            $referer = $request->headers->get('referer');
            $refererHost = is_string($referer) ? parse_url($referer, PHP_URL_HOST) : null;
            $returnUrl = $refererHost === $request->getHost() ? $referer : route('home');

            return Inertia::render('errors/status', ['status' => 413, 'returnUrl' => $returnUrl])
                ->toResponse($request)
                ->setStatusCode(413);
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();
            if (! $request->expectsJson() && (in_array($status, [403, 404, 419, 429], true) || (! config('app.debug') && in_array($status, [500, 503], true)))) {
                return Inertia::render('errors/status', ['status' => $status])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
