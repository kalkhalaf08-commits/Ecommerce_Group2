<?php

use App\Modules\Users\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
Route::prefix('api/v1/auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('verify-phone', [AuthController::class, 'verifyPhone'])
        ->middleware('throttle:verify');
    Route::post('resend-otp', [AuthController::class, 'resendOtp'])
        ->middleware('throttle:send-otp');
    Route::post('login', [AuthController::class, 'login']);
    //->middleware('throttle:login');
    Route::post('refresh-token', [AuthController::class, 'refreshToken']);
    Route::middleware(['api', 'jwt.auth'])->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
    });
});
Route::get('api/v1/test', function () {
    Cache::put('test_key', 'test_value', 60);
    return response()->json(['message' => 'Test route is working']);
});
