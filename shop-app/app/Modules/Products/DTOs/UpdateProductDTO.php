<?php

declare(strict_types=1);

namespace App\Modules\Products\DTOs;
use App\Modules\Products\Http\Requests\UpdateProductRequest;
use Str;
final class UpdateProductDTO
{
    public function __construct(
        public readonly string $productId,
        public readonly ?string $sku = null,
        public readonly ?string $name = null,
        public readonly ?string $slug = null,
        public readonly ?float $price = null,
        public readonly ?bool $isActive = null,
        public readonly array $images = [],
        public readonly ?string $description = null,
    ) {

    }

    public static function fromRequest(UpdateProductRequest $request): self
    {
        $data = $request->validated();
        return new self(
            productId: $request->route('id'),
            sku: $data['sku'] ?? null,
            name: $data['name'] ?? null,
            description: $data['description'] ?? null,
            price: $data['price'] ?? null,
            isActive: $data['is_active'] ?? null,
            images: collect($request->file('images', []))
                ->unique(fn($image) => $image->getClientOriginalName())
                ->values()
                ->all(),
            slug: isset($data['name']) ? Str::slug($data['name']) : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'is_active' => $this->isActive,
            'slug' => $this->slug,
        ], fn($value) => !is_null($value));
    }
}
