<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A suspended or blocked account is signed out on its next request rather than
 * being allowed to keep an existing session.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            $reason = $user->suspension_reason;

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('auth.login')->withErrors([
                'email' => $reason
                    ? 'This account is currently unavailable: '.$reason
                    : 'This account is currently unavailable. Please contact ShiftLink support.',
            ]);
        }

        return $next($request);
    }
}
