package com.app_syr.inventory_service.dto;

import java.util.List;
import java.util.UUID;

public record ReservationRequest(
        UUID orderId,
        String idempotencyKey,
        List<ProductItem> items
) {
}
