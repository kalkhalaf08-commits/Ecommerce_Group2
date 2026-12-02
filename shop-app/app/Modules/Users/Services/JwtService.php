<?php

declare(strict_types=1);

namespace App\Modules\Users\Services;

use App\Modules\Users\DTOs\IssuedToken;
use App\Modules\Users\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Exceptions\UnauthorizedException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;
use stdClass;
/**
 * Issues and validates stateless HS256 access tokens.
 * Logged-out tokens are denied through a cache blocklist keyed by the token's "jti".
 */
final class JwtService
{
    public function issue(User $user, ): IssuedToken
    {
        $now = time();
        $ttl = (int) config('jwt.ttl');
        $token = JWT::encode([
            'iss' => config('jwt.issuer'),
            'sub' => (string) $user->id,
            'role' => $user->role->value,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => (string) Str::uuid(),
        ], $this->secret(), config('jwt.algo'));

        return new IssuedToken($token, 'Bearer', $ttl);
    }


    public function decode(string $token)
    {
        JWT::$leeway = (int) config('jwt.leeway');
        try {
            $claims = JWT::decode($token, new Key($this->secret(), config('jwt.algo')));
        } catch (Throwable) {
            throw new UnauthorizedException();
        }

        if (!isset($claims->sub, $claims->jti, $claims->exp) || Cache::has($this->blocklistKey((string) $claims->jti))) {
            throw new UnauthorizedException();
        }
        return $claims;
    }


    private function blocklistKey(string $jti): string
    {
        return 'jwt:revoked:' . $jti;
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if (strlen($secret) < 32) {
            throw new ApiException('Some thing went wrong. Please try again later.', 500);
        }
        return $secret;
    }
}
