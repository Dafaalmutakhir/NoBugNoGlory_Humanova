<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $allowedRoles = array_filter(func_get_args(), 'is_string');
        $user = $request->user();

        abort_unless(
            $user !== null && in_array($user->role, $allowedRoles, true),
            403,
        );

        return $next($request);
    }
}
