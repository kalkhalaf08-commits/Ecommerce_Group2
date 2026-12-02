<?php

use App\Modules\Orders\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/orders')->middleware(['api', 'jwt.auth'])->group(function () {
    Route::post('/', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/', [OrderController::class, 'index'])->name('orders.index')->middleware('etag');
    Route::get('{order_number}', [OrderController::class, 'show'])->name('orders.show')->middleware('etag');
});

Route::prefix('api/v1/admin/orders')->middleware(['api', 'jwt.auth', 'role:admin'])->group(function () {
    Route::get('/', [OrderController::class, 'indexAdmin'])->name('admin.orders.index')->middleware('etag');
    Route::patch('{order_number}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.update-status');
});
