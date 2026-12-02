<?php

declare(strict_types=1);

namespace App\Modules\Products\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Shared\Http\Responses\ApiResponse;
use App\Modules\Products\DTOs\CategoryDTO;
use App\Modules\Products\Http\Requests\ListCategoriesRequest;
use App\Modules\Products\Http\Requests\StoreCategoryRequest;
use App\Modules\Products\Http\Resources\CategoryResource;
use App\Modules\Products\Services\CategoryService;
final class CategoryController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    public function store(StoreCategoryRequest $request): mixed
    {
        $category = $this->categoryService->create(CategoryDTO::fromRequest($request));
        return $this->success(message: 'Category created successfully.', data: CategoryResource::make($category), status: 201);
    }

    public function index(ListCategoriesRequest $request): mixed
    {
        $categories = $this->categoryService->paginate($request->perPage(), $request->status(), $request->search());
        return $this->paginated(paginator: $categories, resourceClass: CategoryResource::class, message: 'Categories retrieved successfully.');
    }

    public function userIndex(ListCategoriesRequest $request): mixed
    {
        $categories = $this->categoryService->paginate($request->perPage(), true, $request->search());
        return $this->paginated(paginator: $categories, resourceClass: CategoryResource::class, message: 'Categories retrieved successfully.');
    }


}
