<?php

use App\Modules\Products\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;
use App\Modules\Products\Http\Controllers\CategoryController;
// الكتالوج العام: مفتوح للزبون ليتصفح قبل تسجيل الدخول
Route::prefix('api/v1/products')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('products.index')->middleware('etag');
    Route::get('{id}/availability', [ProductController::class, 'availability'])->name('products.availability');
    Route::get('{slug}', [ProductController::class, 'show'])->name('products.show')->middleware('etag');
});

Route::prefix('api/v1/admin/products')->middleware(['api', 'jwt.auth', 'role:admin'])->group(function () {
    Route::post('/', [ProductController::class, 'store'])->name('products.store');
    Route::put('{id}', [ProductController::class, 'update'])->name('products.update');
    Route::get('/', [ProductController::class, 'adminIndex'])->name('admin.products.index')->middleware('etag');
    Route::post('{id}/increase-qty', [ProductController::class, 'increaseQty'])->name('products.increase-qty');
    Route::post('{id}/decrease-qty', [ProductController::class, 'decreaseQty'])->name('products.decrease-qty');
    Route::delete('{id}', [ProductController::class, 'destroy'])->name('products.destroy');
});

Route::prefix('api/v1/admin/categories')->middleware(['api', 'jwt.auth', 'role:admin'])->group(function () {
    Route::post('/', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/', [CategoryController::class, 'index'])->name('categories.index')->middleware('etag');
});
Route::prefix('api/v1/categories')->middleware(['api', 'jwt.auth'])->group(function () {
    Route::get('/', [CategoryController::class, 'userIndex'])->name('categories.user.index')->middleware('etag');
});

Route::get('test', function () {
    return response()->json(['message' => 'Test dfgfgd route works!']);
});

Route::get('hammoud', function () {
    return response()->json(['message' => 'Test dfgfgd route works!']);
});
//docker run --rm -it -v "$(pwd)":/app composer   --ignore-platform-reqs

//docker exec -it e-commerce-app php artisan optimize:clear
