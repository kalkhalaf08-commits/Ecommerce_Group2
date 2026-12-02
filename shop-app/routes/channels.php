<?php


use App\Modules\Orders\Models\Order;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('admin.orders', function (User $user): bool {
    return $user->isAdmin();
});

Broadcast::channel('orders.{orderId}', function (User $user, $orderId): bool {
    $ownerId = Order::query()->whereKey((string) $orderId)->value('user_id');

    return $ownerId !== null && (string) $ownerId === (string) $user->id;
});
