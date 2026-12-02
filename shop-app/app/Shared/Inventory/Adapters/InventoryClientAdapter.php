<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Adapters;

use App\Shared\Exceptions\ApiException;
use App\Shared\Inventory\Contracts\InventoryClientInterface;
use App\Shared\Inventory\DTOs\ItemAvailability;
use App\Shared\Inventory\DTOs\ReservationResult;
use App\Shared\Inventory\DTOs\StockCheckResult;
use App\Shared\Inventory\DTOs\StockLine;
use App\Shared\Inventory\Exceptions\InsufficientStockException;
use App\Shared\Inventory\Exceptions\InventoryResourceNotFoundException;
use App\Shared\Inventory\Exceptions\InventoryTimeoutException;
use App\Shared\Inventory\Exceptions\InventoryUnavailableException;
use App\Shared\Inventory\Grpc\Generated\CheckQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\ConfirmQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\ReleaseQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\ReservationStatus;
use App\Shared\Inventory\Grpc\Generated\ReserveQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\StockItem;
use App\Shared\Inventory\Grpc\InventoryServiceClient;
use Illuminate\Support\Facades\Context;
use Psr\Log\LoggerInterface;
use Throwable;


final class InventoryClientAdapter implements InventoryClientInterface
{
    private const META_REMAINING = 'remaining-quantity';
    private const META_PRODUCT = 'product-id';

    public function __construct(
        private readonly InventoryServiceClient $client,
        private readonly int $timeoutMs,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function checkQuantity(array $items): StockCheckResult
    {
        $request = (new CheckQuantityRequest())->setItems($this->toProtoItems($items));



//2-----------------------------------------------------------------//



        $response = $this->invoke('CheckQuantity', fn () => $this->client->CheckQuantity($request, $this->metadata(), $this->callOptions()));



        $availability = [];
        foreach ($response->getItems() as $item) {
            $availability[] = new ItemAvailability(
                (string) $item->getProductId(),
                $item->getRequestedQuantity(),
                $item->getAvailableQuantity(),
                $item->getSufficient(),
            );
        }

        return new StockCheckResult($availability, $response->getAllAvailable());
    }

    public function reserve(string $reservationId, array $items): ReservationResult
    {
        $request = (new ReserveQuantityRequest())
            ->setReservationId($reservationId)
            ->setItems($this->toProtoItems($items));

        $response = $this->invoke('ReserveQuantity', fn () => $this->client->ReserveQuantity($request, $this->metadata(), $this->callOptions()));

        return new ReservationResult(
            $response->getReservationId(),
            ReservationStatus::name($response->getStatus()),
            (int) $response->getExpiresAtEpoch(),
        );
    }

    public function confirm(string $reservationId): void
    {
        $request = (new ConfirmQuantityRequest())->setReservationId($reservationId);

        $this->invoke('ConfirmQuantity', fn () => $this->client->ConfirmQuantity($request, $this->metadata(), $this->callOptions()));
    }

    public function release(string $reservationId, string $reason = ''): void
    {
        $request = (new ReleaseQuantityRequest())->setReservationId($reservationId)->setReason($reason);

        try {
            $this->invoke('ReleaseQuantity', fn () => $this->client->ReleaseQuantity($request, $this->metadata(), $this->callOptions()));
        } catch (InventoryResourceNotFoundException) {
            $this->logger->info('inventory.release.noop', ['reservation_id' => $reservationId]);
        }
    }



    private function invoke(string $name, callable $rpc): object
    {
        try {
            [$response, $status] = $rpc()->wait();
        } catch (Throwable $e) {
            $this->logger->error('inventory.grpc.channel_error', ['rpc' => $name, 'error' => $e->getMessage()]);
            throw new InventoryUnavailableException($e);
        }

        if ($status->code === GrpcStatus::OK) {
            return $response;
        }

        $this->logger->warning('inventory.grpc.failed', [
            'rpc' => $name,
            'code' => $status->code,
            'details' => $status->details ?? null,
        ]);

        throw $this->translate($status);
    }

    private function translate(object $status): ApiException
    {
        return match ($status->code) {
            GrpcStatus::DEADLINE_EXCEEDED => new InventoryTimeoutException(),
            GrpcStatus::RESOURCE_EXHAUSTED,
            GrpcStatus::FAILED_PRECONDITION => $this->insufficientStock($status),
            GrpcStatus::NOT_FOUND => new InventoryResourceNotFoundException(),
            default => new InventoryUnavailableException(),
        };
    }

    private function insufficientStock(object $status): InsufficientStockException
    {
        $metadata = (array) ($status->metadata ?? []);

        $remaining = $this->firstMetadataValue($metadata, self::META_REMAINING);
        $productId = $this->firstMetadataValue($metadata, self::META_PRODUCT);

        return new InsufficientStockException(
            $productId !== null ? (int) $productId : null,
            $remaining !== null ? (int) $remaining : null,
        );
    }

    private function firstMetadataValue(array $metadata, string $key): ?string
    {
        $values = $metadata[$key] ?? null;

        if (is_array($values)) {
            $values = $values[0] ?? null;
        }

        return ($values === null || $values === '') ? null : (string) $values;
    }

    /**
     * @param list<StockLine> $items
     * @return list<StockItem>
     */
    private function toProtoItems(array $items): array
    {
        return array_map(
            static fn (StockLine $line) => (new StockItem())->setProductId($line->productId)->setQuantity($line->quantity),
            array_values($items),
        );
    }
//2---------------------------------------------------------------//




    private function metadata(): array
    {
        $id = Context::get('correlation_id');

        return $id === null ? [] : ['x-correlation-id' => [(string) $id]];
    }




    private function callOptions(): array
    {
        return ['timeout' => $this->timeoutMs * 1000];
    }
}
