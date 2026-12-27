<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Used in routes as "role:admin", "role:coach" or "role:user". */
class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($request->user()?->hasRole(UserRole::from($role))) {
            return $next($request);
        }

        return redirect()->route('dashboard');
    }
}
