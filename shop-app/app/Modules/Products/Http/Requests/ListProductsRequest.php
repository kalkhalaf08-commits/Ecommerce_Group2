<?php

declare(strict_types=1);

namespace App\Modules\Products\Http\Requests;

use App\Shared\Http\Concerns\ResolvesPerPage;
use Illuminate\Foundation\Http\FormRequest;

final class ListProductsRequest extends FormRequest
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
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'in:all,active,inactive'],
            'category_slug' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function categorySlug(): ?string
    {
        $slug = $this->validated('category_slug');

        return $slug !== null && $slug !== '' ? $slug : null;
    }

    public function search(): ?string
    {
        $term = $this->validated('search');

        return $term !== null && $term !== '' ? $term : null;
    }


    public function status(): bool|null
    {
        return match ($this->validated('status')) {
            'active' => true,
            'inactive' => false,
            default => null,
        };
    }
}
