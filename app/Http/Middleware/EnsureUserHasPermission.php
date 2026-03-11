<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            throw new AuthenticationException();
        }

        if (empty($permissions)) {
            return $next($request);
        }

        if (! $user->hasAnyPermission($permissions)) {
            throw new AuthorizationException('Forbidden');
        }

        return $next($request);
    }
}
