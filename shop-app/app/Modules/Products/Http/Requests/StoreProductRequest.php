<?php

declare(strict_types=1);

namespace App\Modules\Products\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role enforced by the "role:admin" route middleware
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'uuid'],
            'sku' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'is_active' => ['sometimes', 'boolean'],
            'images' => ['nullable', 'array','max:5'], // تعديل لجعل الصورة اختيارية
            'images.*' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif,svg', 'max:2048', 'distinct'],
        ];
    }
}
