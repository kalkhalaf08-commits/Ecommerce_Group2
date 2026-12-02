<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class VerifyPhone extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^09[0-9]{8}$/'],
            'code' => ['required', 'string', 'size:6'],
            'fcm_token' => ['required', 'string'],
        ];
    }
}
