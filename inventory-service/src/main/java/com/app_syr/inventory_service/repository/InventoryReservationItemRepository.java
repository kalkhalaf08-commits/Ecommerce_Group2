package com.app_syr.inventory_service.repository;

import com.app_syr.inventory_service.entity.InventoryReservationItem;
import org.springframework.data.jpa.repository.JpaRepository;

import java.util.Optional;
import java.util.UUID;

public interface InventoryReservationItemRepository extends JpaRepository<InventoryReservationItem, UUID> {
    Optional<InventoryReservationItem> findByReservationId(UUID reservationId);
}
