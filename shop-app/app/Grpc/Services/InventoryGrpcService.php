<?php

namespace App\Grpc\Services;
use App\Grpc\Generated\Inventory\V1\InventoryServiceClient;
use Grpc\ChannelCredentials;
use App\Grpc\Generated\Inventory\V1\GetAvailabilityRequestGRPC;
use App\Grpc\Generated\Inventory\V1\ReserveStockRequestGRPC;
use App\Grpc\Generated\Inventory\V1\ReservationLine;
use App\Grpc\Generated\Inventory\V1\ReservationRequestGRPC;
use App\Grpc\Generated\Inventory\V1\SetStockRequestGRPC;
use App\Grpc\Generated\Inventory\V1\RemoveInventoryItemRequestGRPC;
use App\Shared\Exceptions\ApiException;
use App\Shared\Exceptions\UnavailableServiceException;
use Grpc;
use Illuminate\Support\Facades\Context;
use App\Shared\Exceptions\InsufficientStockException;
use App\Shared\Exceptions\NotFoundException;
use App\Shared\Exceptions\InvalidArgumentException;
class InventoryGrpcService
{
    private InventoryServiceClient $client;
    private int $grpcTimeout;
    public function __construct()
    {
        $grpcHost = config('services.inventory.grpc_host');
        $this->grpcTimeout = config('services.inventory.timeout');

        $this->client = new InventoryServiceClient($grpcHost, [
            'credentials' => ChannelCredentials::createInsecure(),
        ]);
    }

    public function getAvailability(array $productIds): array
    {
        $request = new GetAvailabilityRequestGRPC();
        $request->setProductIds($productIds);

        list($response, $status) = $this->client->GetAvailabilityGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);
        $result = [];
        foreach ($response->getItems() as $item) {
            $result[] = [
                'product_id' => $item->getProductId(),
                'on_hand' => $item->getOnHand(),
                'reserved' => $item->getReserved(),
                'available' => $item->getAvailable(),
            ];
        }
        return $result;
    }

    public function reserveStock(string $orderId, string $idempotencyKey, array $items): array
    {
        $request = new ReserveStockRequestGRPC();
        $request->setOrderId($orderId);
        $request->setIdempotencyKey($idempotencyKey);

        $reservationLines = [];
        foreach ($items as $itemData) {
            $line = new ReservationLine();
            $line->setProductId($itemData['product_id']);
            $line->setQuantity($itemData['quantity']);
            $reservationLines[] = $line;
        }
        $request->setItems($reservationLines);

        list($response, $status) = $this->client->ReserveStockGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);

        return $this->formatReservationResponse($response);
    }

    public function confirmReservation(string $reservationId): array
    {
        $request = new ReservationRequestGRPC();
        $request->setReservationId($reservationId);

        list($response, $status) = $this->client->ConfirmReservationGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);

        return $this->formatReservationResponse($response);
    }

    public function releaseReservation(string $reservationId): array
    {
        $request = new ReservationRequestGRPC();
        $request->setReservationId($reservationId);

        list($response, $status) = $this->client->ReleaseReservationGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);

        return $this->formatReservationResponse($response);
    }

    public function increaseStock(string $productId, int $quantity): void
    {
        $request = new SetStockRequestGRPC();
        $request->setProductId($productId);
        $request->setQuantity($quantity);
        list($_, $status) = $this->client->IncreaseStockGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);
    }

    public function decreaseStock(string $productId, int $quantity): void
    {
        $request = new SetStockRequestGRPC();
        $request->setProductId($productId);
        $request->setQuantity($quantity);
        list($_, $status) = $this->client->DecreaseStockGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);
    }

    public function addInventoryItem(string $productId, int $quantity): void
    {
        $request = new SetStockRequestGRPC();
        $request->setProductId($productId);
        $request->setQuantity($quantity);
        list($_, $status) = $this->client->AddInventoryItemGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);
    }

    public function removeInventoryItem(string $productId): void
    {
        $request = new RemoveInventoryItemRequestGRPC();
        $request->setProductId($productId);
        list($_, $status) = $this->client->RemoveInventoryItemGRPC($request, $this->metadata(), ['timeout' => $this->grpcTimeout])->wait();
        $this->checkStatus($status);
    }

    /**
     * Requirement 6: forward the Correlation ID to the Spring Boot service as gRPC metadata.
     * Keys must be lower-case and values a list. Read at call time because this class lives for the whole request/job.
     *
     * @return array<string, list<string>>
     */
    private function metadata(): array
    {
        $id = Context::get('correlation_id');

        return $id === null ? [] : ['x-correlation-id' => [(string) $id]];
    }

    private function checkStatus($status): void
    {
        //logger()->error('GGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGPPPPPPPPPPPPPPPPPPPPPPPPPPPPPP');
        if ($status->code === \Grpc\STATUS_OK) {
            return;
        }
       // logger()->info('NNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNNN');
        logger()->error('InventoryGrpcService::checkStatus error', ['code' => $status->code, 'details' => $status->details]);
        match ($status->code) {
            \Grpc\STATUS_UNAVAILABLE => throw new UnavailableServiceException('Inventory service is unavailable.'),
            \Grpc\STATUS_NOT_FOUND => throw new NotFoundException($status->details),
            \Grpc\STATUS_INVALID_ARGUMENT => throw new InvalidArgumentException("Invalid argument: {$status->details}"),
            \Grpc\STATUS_RESOURCE_EXHAUSTED => throw new InsufficientStockException("Insufficient stock"),
            default => throw new ApiException("Unexpected error from inventory service: {$status->details}", 500, null, 'inventory_service_error'),
        };
    }
    private function formatReservationResponse($response): array
    {
        $result = [
            'reservation_id' => $response->getReservationId(),
            'order_id' => $response->getOrderId(),
            'status' => $response->getStatus(),
        ];
        if ($response->getExpiresAt()) {
            $result['expires_at'] = date('Y-m-d H:i:s', $response->getExpiresAt()->getSeconds());
        }
        return $result;
    }
}
