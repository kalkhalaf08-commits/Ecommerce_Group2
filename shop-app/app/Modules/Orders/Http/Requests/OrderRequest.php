<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Orders\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'order_number' => ['required', 'integer'],
        ];
    }

    public function validationData(): array
    {
        return array_merge(
            $this->all(),
            ['order_number' => $this->route('order_number')]
        );
    }

    public function orderNumber(): int
    {
        return (int) $this->route('order_number');
    }
}
