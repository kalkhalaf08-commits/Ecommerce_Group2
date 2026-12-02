<?php

declare(strict_types=1);

namespace App\Modules\Products\DTOs;
use App\Modules\Products\Http\Requests\StoreProductRequest;
use Str;
final class ProductDTO
{
    public function __construct(
        public readonly string $categoryId,
        public readonly string $sku,
        public readonly string $slug,
        public readonly string $name,
        public readonly float $price,
        public readonly bool $isActive,
        public readonly array $images = [],
        public readonly ?string $description = null,
    ) {
    }

    public static function fromRequest(StoreProductRequest $request): self
    {
        $data = $request->validated();
        return new self(
            categoryId: $request->input('category_id'),
            sku: $data['sku'],
            name: $data['name'],
            slug: Str::slug($data['name']),
            description: $data['description'],
            price: (float) $data['price'],
            isActive: (bool) $data['is_active'] ?? false,
            images: collect($request->file('images', []))
                ->unique(fn($image) => $image->getClientOriginalName())
                ->values()
                ->all(),
        );
    }

    public function toArray(): array
    {
        return [
            'category_id' => $this->categoryId,
            'sku' => $this->sku,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'is_active' => $this->isActive,
        ];
    }
}
