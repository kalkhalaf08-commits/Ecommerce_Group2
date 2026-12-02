<?php

declare(strict_types=1);

namespace App\Modules\Products\Http\Requests;

use App\Shared\Http\Concerns\ResolvesPerPage;
use Illuminate\Foundation\Http\FormRequest;

final class ChangeProductQtyRequest extends FormRequest
{
    use ResolvesPerPage;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'min:1'],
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
