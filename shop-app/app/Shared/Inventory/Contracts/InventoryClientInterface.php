<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Contracts;

use App\Shared\Inventory\DTOs\ReservationResult;
use App\Shared\Inventory\DTOs\StockCheckResult;
use App\Shared\Inventory\DTOs\StockLine;
use App\Shared\Inventory\Exceptions\InsufficientStockException;
use App\Shared\Inventory\Exceptions\InventoryTimeoutException;
use App\Shared\Inventory\Exceptions\InventoryUnavailableException;

/**
 * Port (Dependency Inversion): business services depend on THIS interface,
 * never on gRPC. The gRPC details live in InventoryClientAdapter.
 */
interface InventoryClientInterface
{
    /**
     * @param list<StockLine> $items
     *
     * @throws InventoryTimeoutException
     * @throws InventoryUnavailableException
     */
    public function checkQuantity(array $items): StockCheckResult;

    /**
     * Holds stock (PENDING reservation with a TTL on the inventory side).
     *
     * @param list<StockLine> $items
     *
     * @throws InsufficientStockException carries the ACTUAL remaining quantity
     * @throws InventoryTimeoutException
     * @throws InventoryUnavailableException
     */
    public function reserve(string $reservationId, array $items): ReservationResult;

    /**
     * Confirms a PENDING reservation (the order was persisted).
     *
     * @throws InventoryTimeoutException
     * @throws InventoryUnavailableException
     */
    public function confirm(string $reservationId): void;

    /**
     * Compensating transaction: returns the held items to stock. Idempotent.
     *
     * @throws InventoryTimeoutException
     * @throws InventoryUnavailableException
     */
    public function release(string $reservationId, string $reason = ''): void;
}
