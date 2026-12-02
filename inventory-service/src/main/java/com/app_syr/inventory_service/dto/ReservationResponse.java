package com.app_syr.inventory_service.dto;

import com.app_syr.inventory_service.entity.InventoryReservation;
import com.app_syr.inventory_service.utils.ReservationStatus;

import java.time.Instant;
import java.time.LocalDateTime;
import java.util.UUID;

public record ReservationResponse(
        UUID reservationId,
        UUID orderId,
        ReservationStatus status,
        LocalDateTime expiresAt
) {
    public static ReservationResponse fromEntity(InventoryReservation reservation) {
        return new ReservationResponse(
                reservation.getId(),
                reservation.getOrderId(),
                reservation.getStatus(),
                reservation.getExpiresAt()
        );
    }
}
