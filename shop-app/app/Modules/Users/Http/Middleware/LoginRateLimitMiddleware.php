<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Middleware;

use App\Shared\Exceptions\TooManyLoginAttemptsException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Brute-force protection for POST /auth/login.
 * After N failed logins (default 5) the client is blocked for 1 minute, counted from the
 * N-th failure. The client key is "email + IP" so one attacker cannot lock out everyone.
 *
 * Only genuine authentication failures (HTTP 401) count; validation errors (422) do not.
 */
final class LoginRateLimitMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $failuresKey = $this->key($request, 'failures');
        $blockKey = $this->key($request, 'block');

        // 1) Already blocked? Reject before touching the controller/DB.
        if (RateLimiter::tooManyAttempts($blockKey, 1)) {
            throw new TooManyLoginAttemptsException(RateLimiter::availableIn($blockKey));
        }

        // 2) Let the rest of the chain run. (Laravel's pipeline converts exceptions into responses,
        //    so a failed login arrives here as a 401 response.)
        $response = $next($request);

        // 3) Inspect the outcome.
        if ($response->getStatusCode() === 401) {
            $attempts = RateLimiter::hit($failuresKey, (int) config('shop.login.window_seconds'));

            if ($attempts >= (int) config('shop.login.max_attempts')) {
                RateLimiter::hit($blockKey, (int) config('shop.login.block_seconds'));
                RateLimiter::clear($failuresKey);
            }
        } elseif ($response->isSuccessful()) {
            RateLimiter::clear($failuresKey);
        }

        return $response;
    }

    private function key(Request $request, string $bucket): string
    {
        $email = mb_strtolower(trim((string) $request->input('email')));

        return sprintf('login:%s:%s', $bucket, sha1($email . '|' . $request->ip()));
    }
}
