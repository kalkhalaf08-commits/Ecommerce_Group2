package com.app_syr.inventory_service.web;

import com.app_syr.inventory_service.entity.InventoryItem;
import com.app_syr.inventory_service.exception.InvalidArgumentException;
import com.app_syr.inventory_service.service.StockAdminService;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PutMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

import java.util.List;
import java.util.UUID;

/**
 * مسارات المخزون التي تستخدمها لوحة الأدمن.
 * تطوير فقط: بدون مصادقة. تُحمى (عبر Laravel) قبل النشر.
 */
@RestController
@RequestMapping("/api/stock")
public class StockController {

    private final StockAdminService stock;

    public StockController(StockAdminService stock) {
        this.stock = stock;
    }

    @GetMapping
    public List<StockRow> list() {
        return stock.listAll().stream().map(StockController::toRow).toList();
    }

    @PutMapping("/{productId}")
    public StockRow set(@PathVariable String productId, @RequestBody SetStockRequest request) {
        if (request == null || request.quantity() == null) {
            throw new InvalidArgumentException("quantity is required");
        }
        if (request.quantity() < 0) {
            throw new InvalidArgumentException("quantity must be zero or greater");
        }
        UUID id;
        try {
            id = UUID.fromString(productId);
        } catch (IllegalArgumentException e) {
            throw new InvalidArgumentException("productId must be a valid UUID");
        }
        return toRow(stock.setAvailable(id, request.quantity()));
    }

    private static StockRow toRow(InventoryItem item) {
        long available = item.getAvailableQuantity();
        return new StockRow(item.getProductId().toString(), available, item.getOnHand(), item.getReserved());
    }
}
