<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponse::error(
                message: 'Unauthenticated.',
                code: 'unauthenticated',
                status: 401,
            );
        }

        if ($roles === [] || $user->hasAnyRole(...$roles)) {
            return $next($request);
        }

        return ApiResponse::error(
            message: 'The authenticated user does not have the required role.',
            code: 'forbidden',
            status: 403,
        );
    }
}
