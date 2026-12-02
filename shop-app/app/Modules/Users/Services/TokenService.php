<?php

namespace App\Modules\Users\Services;

use App\Modules\Users\Models\User;
use App\Modules\Users\DTOs\IssuedToken;
use App\Modules\Users\Models\RefreshToken;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TokenService
{
    private int $REFRESH_TOKEN_TTL;
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        $this->REFRESH_TOKEN_TTL = (int) config('app.refresh_token_TTL');
    }



    public function create(User $user, string $fcmToken)
    {
        $token = Str::random(64);
        $refreshToken = $user->refreshTokens()->create([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addSeconds($this->REFRESH_TOKEN_TTL),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
            'fcm_token' => $fcmToken,
        ]);
        $accessToken = $this->generateAccessToken($user, $refreshToken->id);
        return [
            'access' => $accessToken,
            'refresh' => new IssuedToken($token, 'bearer', $this->REFRESH_TOKEN_TTL),
        ];
    }

    private function generateAccessToken(User $user, string $sessionId): IssuedToken
    {
        $token = JWTAuth::claims([
            'role' => $user->role->value,
            'session_id' => $sessionId,
        ])->fromUser($user);
        return new IssuedToken(
            $token,
            'bearer',
            (int) config('jwt.ttl')
        );
    }

    public function rotateRefreshToken(string $token)
    {
        $hashRefreshToken = hash('sha256', $token);
        $storedToken = RefreshToken::firstWhere('token_hash', $hashRefreshToken);
        if (!$storedToken || !$storedToken->isValid()) {
            throw new ApiException('Invalid refresh token', 401);
        }
        return DB::transaction(function () use ($storedToken) {
            $storedToken->revoke();
            Cache::put("revoked_session:{$storedToken->id}", 'revoked', $storedToken->expires_at->diffInSeconds(now()));
            $user = $storedToken->user;
            return $this->create($user, $storedToken->fcm_token);
        });
    }

    public function revokeTokens(string $accessToken): void
    {
        $refreshTokenId = JWTAuth::setToken($accessToken)->getPayload()->get('session_id');
        if (!$refreshTokenId) {
            return;
        }
        $storedToken = RefreshToken::firstWhere('id', $refreshTokenId);
        if (!$storedToken || !$storedToken->isValid()) {
            return;
        }
        DB::transaction(function () use ($storedToken, $accessToken) {
            $storedToken->revoke();
            Cache::put("revoked_session:{$storedToken->id}", 'revoked', $storedToken->expires_at->diffInSeconds(now()));
            JWTAuth::setToken($accessToken)->invalidate();
        });
    }



}
