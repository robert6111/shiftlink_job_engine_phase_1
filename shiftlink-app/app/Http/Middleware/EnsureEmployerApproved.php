<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An unapproved company may sign in and complete its profile, but it may not
 * publish staffing requests, book workers or approve attendance.
 */
class EnsureEmployerApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $employer = $request->user()?->currentEmployer();

        if (! $employer) {
            return redirect()->route('employer.register');
        }

        if (SystemSetting::boolean('work.require_employer_approval', true) && ! $employer->isApproved()) {
            return redirect()
                ->route('employer.dashboard')
                ->with('warning', 'Your company is '.strtolower($employer->status->label())
                    .'. This action becomes available once ShiftLink approves the company.');
        }

        return $next($request);
    }
}
