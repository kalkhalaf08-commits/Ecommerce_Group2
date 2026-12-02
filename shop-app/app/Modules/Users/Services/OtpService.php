<?php

namespace App\Modules\Users\Services;

use App\Modules\Users\Models\OtpCode;
use App\Modules\Users\Jobs\SendOtpJob;
use App\Shared\Exceptions\FailedSendOtpCodeException;
use App\Shared\Exceptions\FailedVerifyPhoneException;
class OtpService
{
    private int $MAX_ATTEMPTS;
    private int $RESEND_COOLDOWN;
    private int $CODE_TTL;
    public function __construct()
    {
        $this->MAX_ATTEMPTS = config('app.otp.max_attempts', 5);
        $this->RESEND_COOLDOWN = config('app.otp.resend_cooldown', 60);
        $this->CODE_TTL = config('app.otp.code_TTL', 5);
    }
    public function send(string $phone)
    {
        $now = now();
        $otp = OtpCode::where('phone', $phone)->latest()->first();
        if ($otp && $otp->created_at->diffInSeconds($now) < $this->RESEND_COOLDOWN) {
            throw new FailedSendOtpCodeException(message: 'An OTP code has already been sent to this phone number. Please wait before requesting a new one.', errorCode: 'OTP_CODE_ALREADY_SENT');
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        OtpCode::where('phone', $phone)->whereNull('used_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', $now)->update(['revoked_at' => $now]);
        OtpCode::create(
            [
                'phone' => $phone,
                'code_hash' => hash('sha256', $code),
                'expires_at' => $now->addMinutes($this->CODE_TTL),
            ]
        );
        SendOtpJob::dispatch($phone, "Your OTP code is: $code. It will expire in {$this->CODE_TTL} minutes.");
    }

    public function verify(string $phone, string $code)
    {
        $otpCode = $this->validateOtpCode($phone);
        if ($otpCode->code_hash !== hash('sha256', $code)) {
            $otpCode->incrementAttempts();
            return;
        }
        $otpCode->markAsUsed();
        return $otpCode;
    }

    private function validateOtpCode(string $phone): OtpCode
    {
        $otpCode = OtpCode::where('phone', $phone)->latest()->first();
        $this->ensureOtpExists($otpCode);
        $this->ensureOtpIsUsable($otpCode);
        $this->ensureAttemptsAreAvailable($otpCode);
        return $otpCode;
    }

    private function ensureOtpExists(?OtpCode $otpCode): void
    {
        if (!$otpCode) {
            throw new FailedVerifyPhoneException("Invalid phone number or OTP code.", errorCode: 'OTP_CODE_NOT_FOUND');
        }
    }

    private function ensureOtpIsUsable(OtpCode $otpCode): void
    {
        if ($otpCode->isUsed()) {
            throw new FailedVerifyPhoneException("This OTP code has already been consumed.", errorCode: 'OTP_CODE_ALREADY_USED');
        }
        if ($otpCode->isRevoked()) {
            throw new FailedVerifyPhoneException("This OTP code has been revoked.", errorCode: 'OTP_CODE_REVOKED');
        }
        if ($otpCode->isExpired()) {
            throw new FailedVerifyPhoneException("This OTP code has expired.", errorCode: 'OTP_CODE_EXPIRED');
        }
    }

    private function ensureAttemptsAreAvailable(OtpCode $otpCode): void
    {
        if ($otpCode->attempts >= $this->MAX_ATTEMPTS) {
            throw new FailedVerifyPhoneException(
                message: 'You have exceeded the maximum number of attempts to verify the OTP code. Please request a new code and try again later.',
                errorCode: 'OTP_CODE_LOCKED'
            );
        }
    }
}
