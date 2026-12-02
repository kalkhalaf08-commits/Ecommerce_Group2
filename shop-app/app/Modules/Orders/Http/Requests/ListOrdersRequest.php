<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Orders\Enums\OrderStatus;
use App\Shared\Http\Concerns\ResolvesPerPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListOrdersRequest extends FormRequest
{
    use ResolvesPerPage;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', 'string', Rule::enum(OrderStatus::class)],
            'user_id' => ['sometimes', 'string'],
        ];
        return $rules;
    }

    public function status(): ?OrderStatus
    {
        $status = $this->validated('status');

        return $status !== null ? OrderStatus::from($status) : null;
    }

    public function userId(): ?string
    {
        return $this->validated('user_id');
    }
}
