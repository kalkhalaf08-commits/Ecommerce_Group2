package com.app_syr.inventory_service.dto;

import java.util.UUID;

public record InventoryAvailability(
        UUID productId,
        long onHand,
        long reserved
) {
}
