<?php

namespace App\Modules\Users\DTOs;

use App\Modules\Users\Http\Requests\RegisterRequest;
class RegisterDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(public string $name, public string $phone, public string $password, public string $email)
    {
    }
    public static function fromRequest(RegisterRequest $request)
    {
        return new self(
            name: $request->input('name'),
            phone: $request->input('phone'),
            password: $request->input('password'),
            email: (string) $request->input('email'),
        );
    }
}
