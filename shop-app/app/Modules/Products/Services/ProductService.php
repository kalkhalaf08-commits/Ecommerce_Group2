<?php

declare(strict_types=1);

namespace App\Modules\Products\Services;
use App\Modules\Products\DTOs\ProductDTO;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Repositories\ProductRepositoryInterface;
use App\Shared\Exceptions\InvalidArgumentException;
use App\Grpc\Services\InventoryGrpcService;
use App\Modules\Products\DTOs\ChangeProductQtyDTO;
use App\Modules\Products\Repositories\CategoryRepositoryInterface;
use App\Shared\Exceptions\ConflictException;
use App\Shared\Exceptions\NotFoundException;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Storage;
use App\Modules\Products\DTOs\UpdateProductDTO;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
final class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories,
        private readonly InventoryGrpcService $inventory,
    ) {
    }

    public function list(int $perPage, ?string $search = null, ?bool $isActive = null, ?string $categorySlug = null): mixed
    {
        ///$products = $this->products->paginate($perPage, $search, $isActive, $categorySlug);
        //return $products;
        $page = Paginator::resolveCurrentPage();
        $shouldCache = ($search === null || trim($search) === '') && $page < 3;
        $products = null;
        if ($shouldCache) {
            $cacheKey = "product_list_" . hash('sha256', json_encode(
                [
                    'perPage' => $perPage,
                    'page' => $page,
                    'isActive' => $isActive,
                    'categorySlug' => $categorySlug
                ],
                JSON_THROW_ON_ERROR
            ));
            $products = $this->productListCache()->remember($cacheKey, now()->addMinutes(10), function () use ($perPage, $search, $isActive, $categorySlug) {
                return $this->products->paginate($perPage, $search, $isActive, $categorySlug);
            });
        } else {
            $products = $this->products->paginate($perPage, $search, $isActive, $categorySlug);
        }
        $productIds = collect($products->items())->pluck('id')->all();
        if (empty($productIds)) {
            return $products;
        }
        $inventoryItems = [];
        try {
            $inventoryItems = $this->inventory->getAvailability($productIds);
        } catch (\Throwable $e) {
            logger()->warning('Failed to fetch bulk inventory for product list.', ['error' => $e->getMessage()]);
        }
        $inventoryByProductId = collect($inventoryItems)->keyBy('product_id');
        $products->through(function ($product) use ($inventoryByProductId) {
            $inventory = $inventoryByProductId->get($product->id);
            $product->setAttribute('available', data_get($inventory, 'available', "unknown"));
            return $product;
        });
        return $products;
    }

    public function create(ProductDTO $dto): Product
    {
        if ($this->products->existBySku($dto->sku)) {
            throw new ConflictException('Product with the same SKU already exists. Please choose a different SKU.');
        }
        if (!$this->categories->existById($dto->categoryId)) {
            throw new NotFoundException('Category with the given ID does not exist.');
        }
        if ($this->products->existBySlug($dto->slug)) {
            throw new ConflictException('The generated slug for the product name already taken. Please choose a different name.');
        }
        $product = $this->products->create($dto);
        $this->inventory->addInventoryItem($product->id, 0);
        $this->uploadImages($dto->images, $product);
        $this->productListCache()->flush();
        return $product;
    }


    private function uploadImages(array $images, Product $product): void
    {
        try {
            foreach ($images as $image) {
                $path = $image->store('products', 's3');
                $url = Storage::url($path);
                $product->images()->create([
                    'url' => $url,
                    'filename' => $image->getClientOriginalName(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error("Error occurred while uploading product images: " . $e->getMessage());
        }
    }

    public function update(UpdateProductDTO $dto): Product
    {
        $product = $this->products->findById($dto->productId) ?? throw new NotFoundException('Product with the given ID does not exist.');
        if (empty($dto->toArray())) {
            throw new InvalidArgumentException('No data provided for update.');
        }
        $oldSlug = $product->getAttribute('slug');
        $skuIsProvided = !empty($dto->sku);
        $skuChanged = $skuIsProvided && $dto->sku !== $product->getAttribute('sku');
        $skuExists = $skuChanged && $this->products->existBySku($dto->sku);
        if ($skuExists) {
            throw new ConflictException('Product with the same SKU already exists.');
        }
        $nameIsProvided = !empty($dto->name);
        $nameChanged = $nameIsProvided && $dto->name !== $product->getAttribute('name');
        $nameExits = $nameChanged && $this->products->existBySlug($dto->slug);
        if ($nameExits) {
            throw new ConflictException('The generated slug for the product name already taken. Please choose a different name.');
        }
        $product = $this->products->update($product, $dto);
        $this->uploadImages($dto->images, $product);
        try {
            $inventory = $this->inventory->getAvailability([$product->id])[0];
            $product->setAttribute('available', data_get($inventory, 'available', "unknown"));
        } catch (\Throwable $_) {
            Log::error("Error occurred while checking product availability: " . $_->getMessage());
            $product->setAttribute('available', "unknown");
        } finally {
            logger()->info("Product updated successfully. Flushing relevant cache entries.", ['product_id' => $product->id]);
            $this->productListCache()->flush();
            $this->productDetailsCache()->forget($this->cacheKey($oldSlug));
        }
        return $product;
    }



    public function increaseProductQty(ChangeProductQtyDTO $dto): void
    {
        if (!$this->products->existById($dto->productId)) {
            throw new NotFoundException('Product with the given ID does not exist.');
        }
        $this->inventory->increaseStock($dto->productId, $dto->quantity);
    }

    public function decreaseProductQty(ChangeProductQtyDTO $dto): void
    {
        if (!$this->products->existById($dto->productId)) {
            throw new NotFoundException('Product with the given ID does not exist.');
        }
        $this->inventory->decreaseStock($dto->productId, $dto->quantity);
    }


    private function cacheKey(string $slug): string
    {
        return "product_" . hash('sha256', $slug);
    }


    public function getProductBySlug(string $slug)
    {
        $cacheKey = $this->cacheKey($slug);
        $product = $this->productDetailsCache()->remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use ($slug) {
                return $this->products->findBySlug($slug, ['images', 'category']) ?? throw new NotFoundException('Product with the given slug does not exist.');
            }
        );
        //  $product = $this->products->findBySlug($slug, ['images', 'category']) ?? throw new NotFoundException('Product with the given slug does not exist.');
        try {
            $inventory = $this->inventory->getAvailability([$product->id])[0];
            $product->setAttribute('available', data_get($inventory, 'available', "unknown"));
            return $product;
        } catch (\Throwable $_) {
            Log::error("Error occurred while checking product availability: " . $_->getMessage());
            return $product->setAttribute('available', "unknown");
        }
    }

    private function productDetailsCache()
    {
        $cache = Cache::store('redis');
        return $cache->tags(['product_details']);
    }

    private function productListCache()
    {
        $cache = Cache::store('redis');
        return $cache->tags(['product_list']);
    }
}
