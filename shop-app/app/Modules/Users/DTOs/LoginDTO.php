<?php

namespace App\Modules\Users\DTOs;

use App\Modules\Users\Http\Requests\LoginRequest;

class LoginDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(public string $phone, public string $password, public string $fcmToken)
    {
    }
    public static function fromRequest(LoginRequest $request)
    {

        return new self(
            $request->input('phone'),
            $request->input('password'),
            $request->input('fcm_token'),
        );
    }


}
