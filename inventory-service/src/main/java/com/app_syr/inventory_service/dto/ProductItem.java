package com.app_syr.inventory_service.dto;

import java.util.UUID;

public record ProductItem(
        UUID productId,
        long quantity
) {
}
