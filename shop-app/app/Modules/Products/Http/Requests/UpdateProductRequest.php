<?php

declare(strict_types=1);

namespace App\Modules\Products\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role enforced by the "role:admin" route middleware
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id' => ['required', 'uuid'],
            'sku' => ['sometimes', 'string', 'max:64'],
            'name' => ['sometimes', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'is_active' => ['sometimes', 'boolean'],
            'images' => ['sometimes', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpg,png,jpeg,gif,svg', 'max:2048', 'distinct'],
        ];
    }

    public function validationData(): array
    {
        return array_merge(
            $this->all(),
            ['id' => $this->route('id')]
        );
    }
}
