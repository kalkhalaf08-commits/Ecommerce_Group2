<?php

declare(strict_types=1);

namespace App\Modules\Orders\Repositories;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function create(array $order, array $items): Order
    {
        $model = Order::query()->create($order);
        $model->items()->createMany($items);
        return $model->load('items');
    }

    public function findById(int $id): ?Order
    {
        return Order::query()->with(['items', 'user'])->find($id);
    }

    public function paginate(int $perPage, ?string $userId = null, ?OrderStatus $status = null): LengthAwarePaginator
    {
        return Order::query()
            ->with(['items.product', 'user'])
            ->when($userId, fn(Builder $q) => $q->where('user_id', $userId))
            ->when($status, fn(Builder $q) => $q->where('status', $status->value))
            ->latest('created_at')->paginate($perPage);
    }

    public function updateStatus(Order $order, OrderStatus $status): Order
    {
        $order->update(['status' => $status]);

        return $order->refresh()->load(['items', 'user']);
    }

    public function findByOrderNumber(int $orderNumber): ?Order
    {
        return Order::query()->with(['items', 'user', 'items.product'])->where('order_number', $orderNumber)->first();  
    }
}
