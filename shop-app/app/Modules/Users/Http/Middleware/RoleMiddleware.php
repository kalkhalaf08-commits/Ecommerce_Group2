<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Middleware;

use App\Shared\Exceptions\ForbiddenException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;

final class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $payload = JWTAuth::parseToken()->getPayload();
        $tokenRoles = (array) $payload->get('role') ?? [];
        $hasRole = array_intersect($roles, $tokenRoles);
        if (empty($hasRole)) {
            throw new ForbiddenException();
        }
        return $next($request);
    }
}
