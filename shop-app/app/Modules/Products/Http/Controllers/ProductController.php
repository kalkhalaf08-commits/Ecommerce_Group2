<?php

declare(strict_types=1);

namespace App\Modules\Products\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Products\Http\Requests\UpdateProductRequest;
use App\Modules\Products\Http\Requests\ListProductsRequest;
use App\Modules\Products\Http\Requests\StoreProductRequest;
use App\Modules\Products\Http\Resources\ProductResource;
use App\Modules\Products\Services\ProductService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use App\Modules\Products\DTOs\ProductDTO;
use App\Modules\Products\Http\Requests\ChangeProductQtyRequest;
use App\Modules\Products\DTOs\ChangeProductQtyDTO;
use App\Modules\Products\DTOs\UpdateProductDTO;
final class ProductController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ProductService $products)
    {
    }

    public function index(ListProductsRequest $request)
    {
        $products = $this->products->list($request->perPage(), $request->search(), true, $request->categorySlug());
        return $this->paginated(paginator: $products, resourceClass: ProductResource::class, message: 'Products retrieved successfully.');
    }

    public function adminIndex(ListProductsRequest $request)
    {
        return $this->paginated(
            $this->products->list($request->perPage(), $request->search(), $request->status(), $request->categorySlug()),
            ProductResource::class,
            message: 'Products retrieved successfully.'
        );
    }

    public function increaseQty(ChangeProductQtyRequest $request): JsonResponse
    {
        $this->products->increaseProductQty(ChangeProductQtyDTO::fromRequest($request));
        return $this->success(message: 'Product quantity increased successfully.');
    }

    public function decreaseQty(ChangeProductQtyRequest $request): JsonResponse
    {
        $this->products->decreaseProductQty(ChangeProductQtyDTO::fromRequest($request));
        return $this->success(message: 'Product quantity decreased successfully.');
    }


    // public function show(string $slug)
    // {
    //     return $this->success(data: new ProductResource($this->products->getProductBySlug($slug)), message: 'Product retrieved successfully.');
    // }

// يقبل الـ slug أو معرّف المنتج (UUID): الواجهة قد ترسل أيّهما
/** توفّر المنتج: يقرأ الكمية المتاحة من Spring عبر gRPC */
public function availability(string $id, \Illuminate\Http\Request $request): JsonResponse
{
    $quantity = max(1, (int) $request->query('quantity', 1));
    $stock = app(\App\Grpc\Services\InventoryGrpcService::class)->getAvailability([$id]);
    $row = $stock[$id] ?? 0;
    $available = (int) (is_array($row) ? ($row['available'] ?? 0) : $row);

    return $this->success(
        data: ['product_id' => $id, 'quantity' => $quantity, 'available_quantity' => $available, 'in_stock' => $available >= $quantity],
        message: 'Availability retrieved successfully.'
    );
}

/** الحذف هنا تعطيل للمنتج لأنه مرتبط بطلبات سابقة */
public function destroy(string $id): JsonResponse
{
    \App\Modules\Products\Models\Product::query()->whereKey($id)->update(['is_active' => false]);

    return $this->success(message: 'Product deactivated successfully.');
}

public function show(string $slug)
{
    $product = \Illuminate\Support\Str::isUuid($slug)
        ? \App\Modules\Products\Models\Product::query()->whereKey($slug)->where('is_active', true)->first()
        : null;
    $product ??= $this->products->getProductBySlug($slug);

    return $this->success(data: new ProductResource($product), message: 'Product retrieved successfully.');
}



    public function store(StoreProductRequest $request): mixed
    {
        // قاعدة البيانات تشترط فئة لكل منتج. إن لم ترسل الواجهة فئة نستخدم فئة افتراضية.
if (! $request->filled('category_id')) { // تعديل
    $request->merge(['category_id' => \App\Modules\Products\Models\Category::firstOrCreate(
        ['slug' => 'general'],
        ['name' => 'General'],
    )->id]);
}

        $product = $this->products->create(ProductDTO::fromRequest($request));
        return $this->success(message: 'Product created successfully.', data: ProductResource::make($product), status: 201);
    }

    public function update(UpdateProductRequest $request): JsonResponse
    {
        $product = $this->products->update(UpdateProductDTO::fromRequest($request));
        return $this->success(message: 'Product updated successfully.', data: ProductResource::make($product));
    }

}
