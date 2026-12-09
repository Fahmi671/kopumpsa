<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(
        Request $request,
        Closure $next,
        string $role
    ): Response {

        // Check whether the user is logged in
        if (!$request->user()) {
            abort(401, 'Please log in first.');
        }

        // Check whether the user has the required role
        if ($request->user()->role !== $role) {

            abort(
                403,
                'Access denied. You are not authorised to access this information.'
            );

        }

        return $next($request);
    }
}
