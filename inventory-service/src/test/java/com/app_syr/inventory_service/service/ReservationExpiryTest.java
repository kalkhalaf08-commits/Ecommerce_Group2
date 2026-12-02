//package com.app_syr.inventory_service.service;
//
//import com.app_syr.inventory_service.entity.Inventory;
//import com.app_syr.inventory_service.scheduler.ReservationExpiryJob;
//import org.junit.jupiter.api.BeforeEach;
//import org.junit.jupiter.api.Test;
//import org.springframework.beans.factory.annotation.Autowired;
//import org.springframework.boot.test.context.SpringBootTest;
//import org.springframework.test.context.TestPropertySource;
//
//import java.util.List;
//import java.util.UUID;
//
//import static org.assertj.core.api.Assertions.assertThat;
//
///** TTL is set to zero so a PENDING reservation is already "expired" the moment it is created. */
//@SpringBootTest
//@TestPropertySource(properties = {
//        "inventory.reservation.ttl=PT0S",
//        "spring.datasource.url=jdbc:h2:mem:inventory_expiry_test;MODE=MySQL;DB_CLOSE_DELAY=-1"
//})
//class ReservationExpiryTest {
//
//    @Autowired
//    InventoryService inventory;
//    @Autowired
//    ReservationExpiryService expiry;
//    @Autowired
//    ReservationExpiryJob job;
//    @Autowired
//    ProductStockRepository stockRepository;
//    @Autowired
//    ReservationRepository reservationRepository;
//
//    @BeforeEach
//    void seed() {
//        reservationRepository.deleteAll();
//        stockRepository.deleteAll();
//        stockRepository.save(new Inventory(1L, 10));
//    }
//
//    @Test
//    void theCronJobReturnsStockOfReservationsNobodyConfirmed() {
//        String id = UUID.randomUUID().toString();
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//        assertThat(stockRepository.findById(1L).orElseThrow().getQuantity()).isEqualTo(6);
//
//        job.releaseExpiredReservations();
//
//        assertThat(stockRepository.findById(1L).orElseThrow().getQuantity()).isEqualTo(10);
//        assertThat(reservationRepository.findById(id).orElseThrow().getState()).isEqualTo(ReservationState.EXPIRED);
//    }
//
//    @Test
//    void confirmedReservationsAreNeverExpired() {
//        String id = UUID.randomUUID().toString();
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//        inventory.confirm(id);
//
//        assertThat(expiry.findExpiredIds(10)).doesNotContain(id);
//        assertThat(expiry.expire(id)).isFalse();
//        assertThat(stockRepository.findById(1L).orElseThrow().getQuantity()).isEqualTo(6);
//    }
//
//    @Test
//    void expiringTwiceReturnsTheStockOnlyOnce() {
//        String id = UUID.randomUUID().toString();
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//
//        assertThat(expiry.expire(id)).isTrue();
//        assertThat(expiry.expire(id)).isFalse();
//
//        assertThat(stockRepository.findById(1L).orElseThrow().getQuantity()).isEqualTo(10);
//    }
//}
