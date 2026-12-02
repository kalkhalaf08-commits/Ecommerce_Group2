<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use App\Shared\Http\Concerns\ResolvesPerPage;
use Illuminate\Foundation\Http\FormRequest;

final class ListNotificationsRequest extends FormRequest
{
    use ResolvesPerPage;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']];
    }
}
