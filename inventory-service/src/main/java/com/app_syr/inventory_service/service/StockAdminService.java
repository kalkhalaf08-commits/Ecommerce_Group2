package com.app_syr.inventory_service.service;

import com.app_syr.inventory_service.entity.InventoryItem;
import com.app_syr.inventory_service.repository.InventoryItemRepository;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.List;
import java.util.UUID;

@Service
public class StockAdminService {

    private final InventoryItemRepository items;

    public StockAdminService(InventoryItemRepository items) {
        this.items = items;
    }

    @Transactional(readOnly = true)
    public List<InventoryItem> listAll() {
        return items.findAll();
    }

    /** يضبط الكمية المتاحة: onHand = المطلوب + المحجوز، وينشئ الصف إن لم يكن موجوداً. */
    @Transactional
    public InventoryItem setAvailable(UUID productId, long desired) {
        InventoryItem item = items.findByProductId(productId).orElseGet(() -> {
            InventoryItem created = new InventoryItem();
            created.setProductId(productId);
            return created;
        });
        item.setOnHand(desired + item.getReserved());
        return items.save(item);
    }
}
