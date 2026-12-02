<?php

declare(strict_types=1);

namespace App\Modules\Products\DTOs;
use App\Modules\Products\Http\Requests\StoreCategoryRequest;
use Dotenv\Util\Str;
use Illuminate\Http\UploadedFile;
/** Immutable view of a product that OTHER modules may depend on (no Eloquent leakage). */
final class CategoryDTO
{
    public function __construct(
        public readonly string $name,
        public readonly bool $isActive,
        public readonly string $slug,
        public readonly UploadedFile $image,
        public readonly ?string $description = null,
        public readonly ?string $parentId = null
    ) {

    }

    public static function fromRequest(StoreCategoryRequest $request): self
    {
        return new self(
            name: $request->input('name'),
            slug: str()->slug($request->input('name')),
            description: $request->input('description'),
            isActive: $request->boolean('is_active', true),
            parentId: $request->input('parent_id'),
            image: $request->file('image')
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'slug' => $this->slug,
            'is_active' => $this->isActive,
            'parent_id' => $this->parentId,
        ];
    }
}
