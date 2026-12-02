<?php
// GENERATED CODE -- DO NOT EDIT!

namespace App\Grpc\Generated\Inventory\V1;

/**
 */
class InventoryServiceClient extends \Grpc\BaseStub {

    /**
     * @param string $hostname hostname
     * @param array $opts channel options
     * @param \Grpc\Channel $channel (optional) re-use channel object
     */
    public function __construct($hostname, $opts, $channel = null) {
        parent::__construct($hostname, $opts, $channel);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\GetAvailabilityRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function GetAvailabilityGRPC(\App\Grpc\Generated\Inventory\V1\GetAvailabilityRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/GetAvailabilityGRPC',
        $argument,
        ['\App\Grpc\Generated\Inventory\V1\GetAvailabilityResponseGRPC', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\ReserveStockRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function ReserveStockGRPC(\App\Grpc\Generated\Inventory\V1\ReserveStockRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ReserveStockGRPC',
        $argument,
        ['\App\Grpc\Generated\Inventory\V1\ReservationResponseGRPC', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\ReservationRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function ConfirmReservationGRPC(\App\Grpc\Generated\Inventory\V1\ReservationRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ConfirmReservationGRPC',
        $argument,
        ['\App\Grpc\Generated\Inventory\V1\ReservationResponseGRPC', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\ReservationRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function ReleaseReservationGRPC(\App\Grpc\Generated\Inventory\V1\ReservationRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ReleaseReservationGRPC',
        $argument,
        ['\App\Grpc\Generated\Inventory\V1\ReservationResponseGRPC', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\SetStockRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function IncreaseStockGRPC(\App\Grpc\Generated\Inventory\V1\SetStockRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/IncreaseStockGRPC',
        $argument,
        ['\Google\Protobuf\GPBEmpty', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\SetStockRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function DecreaseStockGRPC(\App\Grpc\Generated\Inventory\V1\SetStockRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/DecreaseStockGRPC',
        $argument,
        ['\Google\Protobuf\GPBEmpty', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\SetStockRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function AddInventoryItemGRPC(\App\Grpc\Generated\Inventory\V1\SetStockRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/AddInventoryItemGRPC',
        $argument,
        ['\Google\Protobuf\GPBEmpty', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Generated\Inventory\V1\RemoveInventoryItemRequestGRPC $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function RemoveInventoryItemGRPC(\App\Grpc\Generated\Inventory\V1\RemoveInventoryItemRequestGRPC $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/RemoveInventoryItemGRPC',
        $argument,
        ['\Google\Protobuf\GPBEmpty', 'decode'],
        $metadata, $options);
    }

}
