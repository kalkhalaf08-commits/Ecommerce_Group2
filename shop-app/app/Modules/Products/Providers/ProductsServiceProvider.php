<?php

declare(strict_types=1);

namespace App\Modules\Products\Providers;

use App\Modules\Products\Repositories\CategoryRepositoryInterface;
use App\Modules\Products\Repositories\EloquentProductRepository;
use App\Modules\Products\Repositories\ProductRepositoryInterface;
use App\Modules\Products\Services\ProductService;
use Illuminate\Support\ServiceProvider;
use App\Modules\Products\Repositories\EloquentCategoryRepository;
final class ProductsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductRepositoryInterface::class, EloquentProductRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, EloquentCategoryRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
    }
}
