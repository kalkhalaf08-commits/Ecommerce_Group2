<?php

declare(strict_types=1);

namespace App\Modules\Products\Repositories;

use App\Modules\Products\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Modules\Products\DTOs\ProductDTO;
use App\Modules\Products\DTOs\UpdateProductDTO;

interface ProductRepositoryInterface
{

    public function paginate(int $perPage, ?string $search = null, ?bool $isActive = null, ?string $categoryId = null): LengthAwarePaginator;

    public function findById(string $id): ?Product;

    public function findBySlug(string $slug, array $with = []): ?Product;


    public function existById(string $id): bool;
    public function existBySlug(string $slug): bool;
    public function existBySku(string $sku): bool;

    public function findActiveByIds(array $ids): Collection;
    public function findBySku(string $sku): ?Product;
    public function create(ProductDTO $dto): Product;

    public function update(Product $product, UpdateProductDTO $dto): Product;

    public function delete(Product $product): void;


}
