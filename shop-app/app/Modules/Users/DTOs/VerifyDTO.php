<?php

namespace App\Modules\Users\DTOs;

use App\Modules\Users\Http\Requests\LoginRequest;
use App\Modules\Users\Http\Requests\VerifyPhone;

class VerifyDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(public string $phone, public string $code, public string $fcmToken)
    {
    }
    public static function fromRequest(VerifyPhone $request)
    {

        return new self(
            $request->input('phone'),
            $request->input('code'),
            $request->input('fcm_token'),
        );
    }


}
