package com.app_syr.inventory_service.web;

/** quantity = الكمية المتاحة للبيع (onHand - reserved). */
public record StockRow(String productId, long quantity, long onHand, long reserved) {
}
