<?php

declare(strict_types=1);

namespace App\Modules\Products\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use App\Modules\Products\Models\Category;
use App\Modules\Products\DTOs\CategoryDTO;
final class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function create(CategoryDTO $dto): Category
    {
        return Category::query()->create($dto->toArray());
    }
    public function existById(string $id): bool
    {
        return Category::query()->where('id', $id)->exists();
    }

    public function existBySlug(string $slug): bool
    {
        return Category::query()->where('slug', $slug)->exists();
    }

    public function findBySlug(string $slug): ?Category
    {
        return Category::query()->where('slug', $slug)->first();
    }

    public function paginate(int $perPage, ?string $search = null, ?bool $isActive = null, ?string $parentId = null): LengthAwarePaginator
    {
        return Category::query()->with(['image'])
            ->when($isActive !== null, fn(Builder $query) => $query->where('is_active', $isActive))
            ->when($parentId !== null, fn(Builder $query) => $query->where('parent_id', $parentId))
            ->when($search, fn(Builder $query, string $term) => $query->where(
                fn(Builder $q) =>
                    $q->where('name', 'like', '%' . $term . '%')
            ))
            ->latest('created_at')
            ->paginate($perPage);
    }

    public function findById(string $id): ?Category
    {
        return Category::query()->find($id);
    }


    public function update(Category $category, array $attributes): Category
    {
        $category->fill($attributes)->save();

        return $category->refresh();
    }
}
