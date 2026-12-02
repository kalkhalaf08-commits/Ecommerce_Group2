<?php

declare(strict_types=1);

namespace App\Modules\Products\Repositories;

use App\Modules\Products\DTOs\CategoryDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Modules\Products\Models\Category;

interface CategoryRepositoryInterface
{

    public function paginate(int $perPage, ?string $search = null, ?bool $isActive = null, ?string $categoryId = null): LengthAwarePaginator;

    public function findById(string $id): ?Category;
    public function existById(string $id): bool;
    public function existBySlug(string $slug): bool;
    public function findBySlug(string $slug): ?Category;
    public function create(CategoryDTO $dto): Category;

    public function update(Category $category, array $attributes): Category;

}
