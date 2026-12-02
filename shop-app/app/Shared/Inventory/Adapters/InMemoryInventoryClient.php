<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Adapters;

use App\Shared\Inventory\Contracts\InventoryClientInterface;
use App\Shared\Inventory\DTOs\ItemAvailability;
use App\Shared\Inventory\DTOs\ReservationResult;
use App\Shared\Inventory\DTOs\StockCheckResult;
use App\Shared\Inventory\DTOs\StockLine;
use App\Shared\Inventory\Exceptions\InsufficientStockException;
use Throwable;

/**
 * In-memory stand-in for the Spring Boot service (INVENTORY_DRIVER=fake).
 * Lets Laravel run end-to-end before the inventory service exists, and doubles as a
 * spy/stub in tests (call log + scripted failures).
 */
final class InMemoryInventoryClient implements InventoryClientInterface
{
    /** @var array<int, int> productId => quantity */
    private array $stock = [];

    /** @var array<string, array{status: string, items: list<StockLine>}> */
    private array $reservations = [];

    /** @var list<array{0: string, 1: array<string, mixed>}> chronological RPC log */
    public array $calls = [];

    private ?Throwable $reserveFailure = null;
    private ?Throwable $confirmFailure = null;
    private ?Throwable $releaseFailure = null;

    public function __construct(private readonly int $defaultStock = 100)
    {
    }

    public function setStock(int $productId, int $quantity): self
    {
        $this->stock[$productId] = $quantity;

        return $this;
    }

    public function remaining(int $productId): int
    {
        return $this->stock[$productId] ?? $this->defaultStock;
    }

    public function failNextReserveWith(Throwable $e): self
    {
        $this->reserveFailure = $e;

        return $this;
    }

    public function failNextConfirmWith(Throwable $e): self
    {
        $this->confirmFailure = $e;

        return $this;
    }

    public function failNextReleaseWith(Throwable $e): self
    {
        $this->releaseFailure = $e;

        return $this;
    }

    /** @return list<string> names of the RPCs invoked so far, in order */
    public function callNames(): array
    {
        return array_map(static fn (array $call) => $call[0], $this->calls);
    }

    public function checkQuantity(array $items): StockCheckResult
    {
        $this->calls[] = ['CheckQuantity', ['items' => $items]];

        $result = [];
        $all = true;
        foreach ($items as $line) {
            $available = $this->remaining($line->productId);
            $ok = $available >= $line->quantity;
            $all = $all && $ok;
            $result[] = new ItemAvailability($line->productId, $line->quantity, $available, $ok);
        }

        return new StockCheckResult($result, $all);
    }

    public function reserve(string $reservationId, array $items): ReservationResult
    {
        $this->calls[] = ['ReserveQuantity', ['reservation_id' => $reservationId, 'items' => $items]];

        if ($this->reserveFailure !== null) {
            $e = $this->reserveFailure;
            $this->reserveFailure = null;
            throw $e;
        }

        if (isset($this->reservations[$reservationId])) {
            return new ReservationResult($reservationId, $this->reservations[$reservationId]['status'], time() + 300);
        }

        foreach ($items as $line) {
            $available = $this->remaining($line->productId);
            if ($available < $line->quantity) {
                throw new InsufficientStockException($line->productId, $available);
            }
        }

        foreach ($items as $line) {
            $this->stock[$line->productId] = $this->remaining($line->productId) - $line->quantity;
        }

        $this->reservations[$reservationId] = ['status' => 'RESERVATION_STATUS_PENDING', 'items' => array_values($items)];

        return new ReservationResult($reservationId, 'RESERVATION_STATUS_PENDING', time() + 300);
    }

    public function confirm(string $reservationId): void
    {
        $this->calls[] = ['ConfirmQuantity', ['reservation_id' => $reservationId]];

        if ($this->confirmFailure !== null) {
            $e = $this->confirmFailure;
            $this->confirmFailure = null;
            throw $e;
        }

        if (isset($this->reservations[$reservationId])) {
            $this->reservations[$reservationId]['status'] = 'RESERVATION_STATUS_CONFIRMED';
        }
    }

    public function release(string $reservationId, string $reason = ''): void
    {
        $this->calls[] = ['ReleaseQuantity', ['reservation_id' => $reservationId, 'reason' => $reason]];

        if ($this->releaseFailure !== null) {
            $e = $this->releaseFailure;
            $this->releaseFailure = null;
            throw $e;
        }

        $reservation = $this->reservations[$reservationId] ?? null;
        if ($reservation === null || $reservation['status'] === 'RESERVATION_STATUS_RELEASED') {
            return; // idempotent
        }

        foreach ($reservation['items'] as $line) {
            $this->stock[$line->productId] = $this->remaining($line->productId) + $line->quantity;
        }

        $this->reservations[$reservationId]['status'] = 'RESERVATION_STATUS_RELEASED';
    }
}
