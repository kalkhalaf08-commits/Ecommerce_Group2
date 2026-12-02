<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\DTOs\AuthResult;
use App\Modules\Users\Http\Requests\LoginRequest;
use App\Modules\Users\Http\Requests\RegisterRequest;
use App\Modules\Users\Http\Resources\UserResource;
use App\Modules\Users\Services\AuthService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Modules\Users\DTOs\LoginDTO;
use App\Modules\Users\DTOs\RegisterDTO;
use App\Modules\Users\Http\Requests\VerifyPhone;
use App\Modules\Users\DTOs\VerifyDTO;
use App\Modules\Users\Http\Requests\PhoneRequest;
final class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly AuthService $auth)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $this->auth->register(RegisterDTO::fromRequest($request));
        return $this->success(message: 'Registration successful. Please verify your phone number.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login(LoginDTO::fromRequest($request));
        return $this->success(message: 'Login successful.', data: [
            'user' => (new UserResource($result->user))->resolve(),
            'access_token' => $result->access->toArray(),
            'refresh_token' => $result->refresh->toArray(),
        ]);
    }

    public function verifyPhone(VerifyPhone $request): JsonResponse
    {
        $result = $this->auth->verifyPhone(VerifyDTO::fromRequest($request));
        return $this->success(message: 'Phone number verified successfully.', data: [
            'user' => (new UserResource($result->user))->resolve(),
            'access_token' => $result->access->toArray(),
            'refresh_token' => $result->refresh->toArray(),
        ]);
    }

    public function resendOtp(PhoneRequest $request): JsonResponse
    {
        $this->auth->resendOtp($request->input('phone'));
        return $this->success(message: 'OTP code resent successfully.');
    }



    public function me(Request $request): JsonResponse
    {
        return $this->success(message: 'User retrieved successfully.', data: [
            'user' => (new UserResource($request->user()))->resolve(),
        ]);
    }

    public function logout(): JsonResponse
    {
        $this->auth->logout();
        return $this->success(message: " Logout successful.");
    }

    public function refreshToken(Request $request): JsonResponse
    {
        $request->validate([
            'refresh_token' => 'required|string',
        ]);
        $result = $this->auth->refreshToken($request->input('refresh_token'));
        return $this->success(message: 'Token refreshed successfully.', data: $result);
    }

}
