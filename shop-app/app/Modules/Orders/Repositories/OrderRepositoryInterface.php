<?php

declare(strict_types=1);

namespace App\Modules\Orders\Repositories;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    /**
     * Persists the order header and its items.
     *
     * @param array<string, mixed> $order
     * @param list<array<string, mixed>> $items
     */
    public function create(array $order, array $items): Order;

    public function findById(int $id): ?Order;

    public function findByOrderNumber(int $orderNumber): ?Order;

    public function paginate(int $perPage, ?string $userId = null, ?OrderStatus $status = null): LengthAwarePaginator;


    public function updateStatus(Order $order, OrderStatus $status): Order;
}
