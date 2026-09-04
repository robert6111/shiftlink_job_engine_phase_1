<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Employer team permissions, enforced on the request rather than by hiding a
 * link. A member without the permission receives 403 even by typing the URL.
 */
class EnsureEmployerPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isEmployer()) {
            abort(403);
        }

        foreach ($permissions as $permission) {
            if ($user->hasEmployerPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'Your team role does not include '
            .strtolower(Permission::label($permissions[0] ?? '')).'.');
    }
}
