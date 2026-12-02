<?php

declare(strict_types=1);

namespace App\Modules\Users\Services;

use App\Shared\Exceptions\NotFoundException;
use App\Modules\Users\DTOs\AuthResult;
use App\Modules\Users\DTOs\LoginDTO;
use App\Modules\Users\Models\User;
use App\Modules\Users\Repositories\UserRepositoryInterface;
use App\Shared\Exceptions\UnauthorizedException;
use Illuminate\Support\Facades\Hash;
use App\Modules\Users\DTOs\RegisterDTO;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;
use App\Modules\Users\DTOs\VerifyDTO;
use Tymon\JWTAuth\Facades\JWTAuth;

final class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $repo,
        private readonly OtpService $otpService,
        private readonly TokenService $tokenService,
    ) {
    }



    public function register(RegisterDTO $dto)
    {
        if ($this->repo->existsByPhone($dto->phone)) {
            throw new ApiException('User already exists with this phone number', 422);
        }
        DB::transaction(function () use ($dto, &$user) {
            $user = $this->repo->create([
                'name' => $dto->name,
                'phone' => $dto->phone,
                'email' => $dto->email,
                'password' => Hash::make($dto->password),
                // في وضع التطوير يُعتمد الحساب مباشرة بدل انتظار OTP
                'verified_at' => config('app.otp.bypass') ? now() : null,
            ]);
            if (!config('app.otp.bypass')) {
                $this->otpService->send($dto->phone);
            }
        });
    }
    public function login(LoginDTO $dto): AuthResult
    {
        $user = $this->repo->findByPhone($dto->phone);
        if ($user === null || !Hash::check($dto->password, $user->password)) {
            throw new UnauthorizedException('Invalid credentials');
        }
        if (!$user->isVerified()) {
            throw new UnauthorizedException('Phone number is not verified');
        }
        $tokens = $this->tokenService->create($user, $dto->fcmToken);
        return new AuthResult($user, $tokens['access'], $tokens['refresh']);
    }

    public function resendOtp(string $phone): void
    {
        if (!$this->repo->existsByPhone($phone)) {
            throw new NotFoundException('User not found');
        }
        $this->otpService->send($phone);
    }

    public function verifyPhone(VerifyDTO $dto): AuthResult
    {
        $user = $this->repo->findByPhone($dto->phone)
            ?? throw new NotFoundException('User not found');
        if ($user->isVerified()) {
            throw new ApiException('Phone number is already verified', 422);
        }
        return DB::transaction(function () use ($user, $dto) {
            $this->otpService->verify($dto->phone, $dto->code);
            $user->update([
                'verified_at' => now(),
            ]);
            $tokens = $this->tokenService->create($user, $dto->fcmToken);
            return new AuthResult($user, $tokens['access'], $tokens['refresh']);
        });
    }

    public function logout(): void
    {
        $token = JWTAuth::getToken();
        $this->tokenService->revokeTokens((string) $token);
    }

    public function refreshToken(string $refreshToken)
    {
        return $this->tokenService->rotateRefreshToken($refreshToken);
    }

    public function profile(User $user): User
    {
        return $user;
    }
}
