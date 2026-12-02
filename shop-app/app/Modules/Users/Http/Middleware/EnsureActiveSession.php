<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Middleware;

use App\Shared\Exceptions\UnauthorizedException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
final class EnsureActiveSession
{

    public function handle(Request $request, Closure $next): Response
    {
        $payload = JWTAuth::parseToken()->getPayload();
        $tokenSessionId = $payload->get('session_id');
        try {
            if (Cache::has("revoked_session:{$tokenSessionId}")) {
                throw new UnauthorizedException('Session has been revoked');
            }
        } catch (\Throwable) {
            throw new UnauthorizedException('Session has been revoked');
        }
        return $next($request);
    }
}
