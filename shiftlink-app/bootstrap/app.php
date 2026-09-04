<?php

use App\Http\Middleware\EnsureEmployerApproved;
use App\Http\Middleware\EnsureEmployerPermission;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserRole::class,
            'active' => EnsureUserIsActive::class,
            'employer.approved' => EnsureEmployerApproved::class,
            'employer.can' => EnsureEmployerPermission::class,
        ]);

        // Every authenticated request re-checks that the account is still active.
        $middleware->web(append: [
            EnsureUserIsActive::class,
        ]);

        // The sign-in route is named auth.login, not the framework default
        // "login". Without this a signed-out visitor requesting a portal URL
        // would raise RouteNotFoundException instead of being redirected.
        $middleware->redirectGuestsTo(fn () => route('auth.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Unauthenticated visitors are sent to the public log-in page.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return redirect()->guest(route('auth.login'));
        });
    })->create();
