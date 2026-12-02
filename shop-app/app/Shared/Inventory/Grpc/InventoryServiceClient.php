<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Grpc;

use App\Shared\Inventory\Grpc\Generated\CheckQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\CheckQuantityResponse;
use App\Shared\Inventory\Grpc\Generated\ConfirmQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\ConfirmQuantityResponse;
use App\Shared\Inventory\Grpc\Generated\ReleaseQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\ReleaseQuantityResponse;
use App\Shared\Inventory\Grpc\Generated\ReserveQuantityRequest;
use App\Shared\Inventory\Grpc\Generated\ReserveQuantityResponse;
use Grpc\BaseStub;

/**
 * Hand-maintained gRPC client stub (equivalent to the output of grpc_php_plugin).
 * Each method returns a \Grpc\UnaryCall; call ->wait() to get [$response, $status].
 *
 * Requires the PECL "grpc" extension and the grpc/grpc + google/protobuf composer packages.
 */
class InventoryServiceClient extends BaseStub
{
    private const SERVICE = '/inventory.v1.InventoryService/';

    /**
     * @param string $hostname e.g. "127.0.0.1:9090"
     * @param array<string, mixed> $opts channel options, must contain 'credentials'
     */
    public function __construct(string $hostname, array $opts, $channel = null)
    {
        parent::__construct($hostname, $opts, $channel);
    }

    public function CheckQuantity(CheckQuantityRequest $argument, array $metadata = [], array $options = [])
    {
        return $this->_simpleRequest(
            self::SERVICE . 'CheckQuantity',
            $argument,
            [CheckQuantityResponse::class, 'decode'],
            $metadata,
            $options
        );
    }

    public function ReserveQuantity(ReserveQuantityRequest $argument, array $metadata = [], array $options = [])
    {
        return $this->_simpleRequest(
            self::SERVICE . 'ReserveQuantity',
            $argument,
            [ReserveQuantityResponse::class, 'decode'],
            $metadata,
            $options
        );
    }

    public function ConfirmQuantity(ConfirmQuantityRequest $argument, array $metadata = [], array $options = [])
    {
        return $this->_simpleRequest(
            self::SERVICE . 'ConfirmQuantity',
            $argument,
            [ConfirmQuantityResponse::class, 'decode'],
            $metadata,
            $options
        );
    }

    public function ReleaseQuantity(ReleaseQuantityRequest $argument, array $metadata = [], array $options = [])
    {
        return $this->_simpleRequest(
            self::SERVICE . 'ReleaseQuantity',
            $argument,
            [ReleaseQuantityResponse::class, 'decode'],
            $metadata,
            $options
        );
    }
}
