<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PlaceOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Authorization logic can be added here if needed
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // [إصلاح] الحدود لم تعد أرقاماً مكتوبة داخل القاعدة: تُقرأ من config/shop.php (قابلة للتغيير من .env)
        $maxLines = (int) config('shop.orders.max_lines', 50);
        $maxQuantity = (int) config('shop.orders.max_quantity_per_line', 10);

        return [
            'items' => ['required', 'array', 'min:1', "max:{$maxLines}"],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', "max:{$maxQuantity}"],
        ];
    }

    /**
     * [إصلاح] رسائل مفهومة للمستخدم بدل "The items.0.quantity field must not be greater than 10."
     * (التي تكشف اسم الحقل التقني وفهرسه). كود الحالة يبقى 422 وهو الصحيح لأخطاء التحقق.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Your order must contain at least one product.',
            'items.array' => 'Your order must contain at least one product.',
            'items.min' => 'Your order must contain at least one product.',
            'items.max' => 'An order can contain at most :max different products.',
            'items.*.product_id.required' => 'One of the products in your cart is invalid. Please remove it and add it again.',
            'items.*.product_id.uuid' => 'One of the products in your cart is invalid. Please remove it and add it again.',
            'items.*.quantity.required' => 'Please choose a quantity for every product.',
            'items.*.quantity.integer' => 'Quantity must be a whole number.',
            'items.*.quantity.min' => 'Quantity must be at least :min.',
            'items.*.quantity.max' => 'You can order at most :max units of the same product per order.',
        ];
    }
}
