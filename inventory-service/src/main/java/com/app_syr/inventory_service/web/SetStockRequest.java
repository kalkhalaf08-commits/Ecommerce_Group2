package com.app_syr.inventory_service.web;

/** Body of PUT /api/stock/{productId}. Boxed Integer so a missing field can be reported clearly. */
public record SetStockRequest(Integer quantity) {
}
