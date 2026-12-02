<?php

declare(strict_types=1);

namespace App\Modules\Products\Repositories;

use App\Modules\Products\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use App\Modules\Products\DTOs\ProductDTO;
use App\Modules\Products\DTOs\UpdateProductDTO;
final class EloquentProductRepository implements ProductRepositoryInterface
{


    public function findBySku(string $sku): ?Product
    {
        return Product::query()->where('sku', $sku)->first();
    }

    public function paginate(int $perPage, ?string $search = null, ?bool $isActive = null, ?string $categorySlug = null): LengthAwarePaginator
    {
        return Product::query()->with(['images', 'category:id,slug,name'])
            ->when($isActive !== null, fn(Builder $query) => $query->where('is_active', $isActive)) 
            ->when($categorySlug !== null, fn(Builder $query) => $query->whereHas('category', fn(Builder $q) => $q->where('slug', $categorySlug)))
            ->when($search, fn(Builder $query, string $term) => $query->where(
                fn(Builder $q) =>
                    $q->where('name', 'like', '%' . $term . '%')
            ))
            ->latest('updated_at')
            ->paginate($perPage);
    }

    public function findById(string $id): ?Product
    {
        return Product::query()->find($id);
    }

    public function existById(string $id): bool
    {
        return Product::query()->where('id', $id)->exists();
    }

    public function findActiveByIds(array $ids): Collection
    {
        return Product::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');
    }

    public function create(ProductDTO $dto): Product
    {
        return Product::query()->create($dto->toArray());
    }

    public function update(Product $product, UpdateProductDTO $dto): Product
    {
        $product->fill($dto->toArray())->save();
        return $product->refresh();
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function findBySlug(string $slug, array $with = []): ?Product
    {
        return Product::query()->with($with)->where('slug', $slug)->first();
    }

    public function existBySlug(string $slug): bool
    {
        return Product::query()->where('slug', $slug)->exists();
    }

    public function existBySku(string $sku): bool
    {
        return Product::query()->where('sku', $sku)->exists();
    }


}
