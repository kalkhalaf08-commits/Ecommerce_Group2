package com.app_syr.inventory_service.grpc;
import com.app_syr.inventory_service.dto.InventoryAvailability;
import com.app_syr.inventory_service.dto.ProductItem;
import com.app_syr.inventory_service.dto.ReservationResponse;
import com.app_syr.inventory_service.dto.ReservationRequest;
import com.app_syr.inventory_service.service.InventoryService;
import com.app_syr.inventory_service.utils.ReservationStatus;
import io.grpc.stub.StreamObserver;
import lombok.RequiredArgsConstructor;
import org.springframework.grpc.server.service.GrpcService;
import java.time.LocalDateTime;
import java.time.ZoneOffset;
import java.util.List;
import java.util.UUID;
import com.app_syr.inventory_service.grpc.v1.*;
import com.google.protobuf.Empty;
@GrpcService
@RequiredArgsConstructor
public class InventoryGrpcService
        extends InventoryServiceGrpc.InventoryServiceImplBase {
    private final InventoryService inventoryService;
    @Override
    public void getAvailabilityGRPC(
            GetAvailabilityRequestGRPC request,
            StreamObserver<GetAvailabilityResponseGRPC> responseObserver) {
        List<UUID> variantIds = request.getProductIdsList()
                .stream()
                .map(UUID::fromString)
                .toList();
        List<InventoryAvailability> availability =
                inventoryService.getAvailability(variantIds);

        GetAvailabilityResponseGRPC.Builder response =
                GetAvailabilityResponseGRPC.newBuilder();

        for (InventoryAvailability item : availability) {
            com.app_syr.inventory_service.grpc.v1.InventoryLevel level = com.app_syr.inventory_service.grpc.v1.InventoryLevel.newBuilder()
                    .setProductId(item.productId().toString())
                    .setOnHand(item.onHand())
                    .setReserved(item.reserved())
                    .setAvailable(item.onHand()-item.reserved())
                    .build();

            response.addItems(level);
        }

        responseObserver.onNext(response.build());
        responseObserver.onCompleted();
    }


    // ============================================
    // 2. RESERVE STOCK
    // ============================================

    @Override
    public void reserveStockGRPC(
            ReserveStockRequestGRPC request,
            StreamObserver<ReservationResponseGRPC> responseObserver) {
        var items = request.getItemsList()
                .stream()
                .map(item -> new ProductItem(
                        UUID.fromString(item.getProductId()),
                        item.getQuantity()
                ))
                .toList();
        ReservationRequest command = new ReservationRequest(
                UUID.fromString(request.getOrderId()),
                request.getIdempotencyKey(),
                items
        );
        ReservationResponse result =
                inventoryService.reserve(command);

        responseObserver.onNext(toProto(result));
        responseObserver.onCompleted();
    }


    // ============================================
    // 3. COMMIT RESERVATION
    // ============================================

    @Override
    public void confirmReservationGRPC(
            ReservationRequestGRPC request,
            StreamObserver<ReservationResponseGRPC> responseObserver) {

        UUID reservationId =
                UUID.fromString(request.getReservationId());

        ReservationResponse result =
                inventoryService.confirm(reservationId);

        responseObserver.onNext(toProto(result));
        responseObserver.onCompleted();
    }


    // ============================================
    // 4. RELEASE RESERVATION
    // ============================================

    @Override
    public void releaseReservationGRPC(
            ReservationRequestGRPC request,
            StreamObserver<ReservationResponseGRPC> responseObserver) {

        UUID reservationId =
                UUID.fromString(request.getReservationId());

        ReservationResponse result =
                inventoryService.releaseReservation(reservationId);

        responseObserver.onNext(toProto(result));
        responseObserver.onCompleted();
    }

    @Override
    public void addInventoryItemGRPC(
            SetStockRequestGRPC request,
            StreamObserver<Empty> responseObserver) {
        inventoryService.addInventoryItem(
                UUID.fromString(request.getProductId()),
                request.getQuantity()
        );
        responseObserver.onNext(Empty.newBuilder().build());
        responseObserver.onCompleted();
    }

    @Override
    public void removeInventoryItemGRPC(
            RemoveInventoryItemRequestGRPC request,
            StreamObserver<Empty> responseObserver) {
        inventoryService.removeInventoryItem(
                UUID.fromString(request.getProductId())
        );
        responseObserver.onNext(Empty.newBuilder().build());
        responseObserver.onCompleted();
    }

    @Override
    public void increaseStockGRPC(
            SetStockRequestGRPC request,
            StreamObserver<Empty> responseObserver) {
        inventoryService.increaseStock(
                UUID.fromString(request.getProductId()),
                request.getQuantity()
        );
        responseObserver.onNext(Empty.newBuilder().build());
        responseObserver.onCompleted();
    }

    @Override
    public void decreaseStockGRPC(
            SetStockRequestGRPC request,
            StreamObserver<Empty> responseObserver) {
        inventoryService.decreaseStock(
                UUID.fromString(request.getProductId()),
                request.getQuantity()
        );
        responseObserver.onNext(Empty.newBuilder().build());
        responseObserver.onCompleted();
    }


    // ============================================
    // MAPPING
    // ============================================

    private ReservationResponseGRPC toProto(
            ReservationResponse result) {

        ReservationResponseGRPC.Builder response =
                ReservationResponseGRPC.newBuilder()
                        .setReservationId(
                                result.reservationId().toString()
                        )
                        .setOrderId(result.orderId().toString())
                        .setStatus(toProtoStatus(result.status()));

        if (result.expiresAt() != null) {
            response.setExpiresAt(toTimestamp(result.expiresAt()));
        }

        return response.build();
    }


    private ReservationState toProtoStatus(
            ReservationStatus status) {
        return switch (status) {
            case RESERVED -> ReservationState.RESERVED;
            case CONFIRMED -> ReservationState.CONFIRMED;
            case RELEASED -> ReservationState.RELEASED;
            case EXPIRED -> ReservationState.EXPIRED;
        };
    }
    private com.google.protobuf.Timestamp toTimestamp(
            LocalDateTime instant) {
        return com.google.protobuf.Timestamp.newBuilder()
                .setSeconds(LocalDateTime.now().toEpochSecond(ZoneOffset.UTC))
                .setNanos(instant.getNano())
                .build();
    }
}