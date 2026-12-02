package com.app_syr.inventory_service.entity;

import jakarta.persistence.*;
import lombok.Getter;
import lombok.Setter;
import org.hibernate.annotations.UpdateTimestamp;

import java.time.LocalDateTime;
import java.util.UUID;

@Entity
@Table(name = "inventory_items")
@Getter
@Setter
public class InventoryItem {
    @Id
    @Column(name = "product_id", nullable = false, updatable = false)
    private UUID productId;
    @Column(name = "on_hand", nullable = false)
    private Long onHand = 0L;
    @Column(nullable = false)
    private Long reserved = 0L;
    @UpdateTimestamp
    @Column(name = "updated_at", nullable = false)
    private LocalDateTime updatedAt;
    @Transient
    public Long getAvailableQuantity() {
        return this.onHand - this.reserved;
    }
}