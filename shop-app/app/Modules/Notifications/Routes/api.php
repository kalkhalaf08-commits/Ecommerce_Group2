<?php

use App\Modules\Notifications\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/notifications')->middleware(['api', 'jwt.auth'])->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('notifications.index');
});
