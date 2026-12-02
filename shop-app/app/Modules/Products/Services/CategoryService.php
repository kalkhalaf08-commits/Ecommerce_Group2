<?php

declare(strict_types=1);

namespace App\Modules\Products\Services;
use App\Modules\Products\DTOs\CategoryDTO;
use App\Modules\Products\Models\Category;
use App\Shared\Exceptions\ConflictException;
use App\Shared\Exceptions\NotFoundException;
use Illuminate\Support\Facades\Storage;
use App\Modules\Products\Repositories\CategoryRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\Paginator;
final class CategoryService
{
    public function __construct(
        private CategoryRepositoryInterface $repo
    ) {
    }

    public function create(CategoryDTO $dto)
    {
        if ($dto->parentId !== null && !$this->repo->existById($dto->parentId)) {
            throw new NotFoundException("Parent category with provided ID not found.");
        }
        if ($this->repo->existBySlug($dto->slug)) {
            throw new ConflictException('Category with the same name already exists.');
        }
        $category = Category::query()->create($dto->toArray());
        $path = $dto->image->store('categories', 's3');
        $url = Storage::disk('s3')->url($path);
        $category->image()->create([
            'url' => $url,
            'filename' => $dto->image->getClientOriginalName(),
        ]);
        $this->categoryListCache()->flush();
        return $category;
    }

    public function paginate(int $perPage, ?bool $isActive = null, ?string $search = null, ?string $parentId = null)
    {
        $page = Paginator::resolveCurrentPage();
        $shouldCache = ($search === null || trim($search) === '') && $page < 3;
        $categories = null;
        if ($shouldCache) {
            $cacheKey = "category_list_" . hash('sha256', json_encode(
                [
                    'perPage' => $perPage,
                    'page' => $page,
                    'isActive' => $isActive,
                    'parentId' => $parentId
                ],
                JSON_THROW_ON_ERROR
            ));
            $categories = $this->categoryListCache()->remember($cacheKey, now()->addMinutes(10), function () use ($perPage, $isActive, $search, $parentId) {
                return $this->repo->paginate($perPage, $search, $isActive, $parentId);
            });
        } else {
            $categories = $this->repo->paginate($perPage, $search, $isActive, $parentId);
        }
        return $categories;
    }

    private function categoryListCache()
    {
        return Cache::store('redis')->tags(['category_list']);
    }


}
