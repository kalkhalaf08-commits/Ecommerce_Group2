//package com.app_syr.inventory_service.service;
//
//import com.app_syr.inventory_service.entity.Inventory;
//import com.app_syr.inventory_service.exception.InsufficientStockException;
//import com.app_syr.inventory_service.exception.InvalidReservationStateException;
//import com.app_syr.inventory_service.exception.InvalidRequestException;
//import com.app_syr.inventory_service.exception.ReservationNotFoundException;
//import com.app_syr.inventory_service.exception.StockNotFoundException;
//import org.junit.jupiter.api.BeforeEach;
//import org.junit.jupiter.api.Test;
//import org.springframework.beans.factory.annotation.Autowired;
//import org.springframework.boot.test.context.SpringBootTest;
//
//import java.util.ArrayList;
//import java.util.List;
//import java.util.UUID;
//import java.util.concurrent.CountDownLatch;
//import java.util.concurrent.ExecutorService;
//import java.util.concurrent.Executors;
//import java.util.concurrent.Future;
//import java.util.concurrent.TimeUnit;
//
//import static org.assertj.core.api.Assertions.assertThat;
//import static org.assertj.core.api.Assertions.assertThatThrownBy;
//
//@SpringBootTest
//class InventoryServiceTest {
//
//    @Autowired
//    InventoryService inventory;
//    @Autowired
//    ProductStockRepository stockRepository;
//    @Autowired
//    ReservationRepository reservationRepository;
//
//    @BeforeEach
//    void seed() {
//        reservationRepository.deleteAll();
//        stockRepository.deleteAll();
//        stockRepository.saveAll(List.of(new Inventory(1L, 10), new Inventory(2L, 1)));
//    }
//
//    private int stockOf(long productId) {
//        return stockRepository.findById(productId).orElseThrow().getQuantity();
//    }
//
//    private static String newId() {
//        return UUID.randomUUID().toString();
//    }
//
//    @Test
//    void reserveDeductsStockAndCreatesAPendingReservation() {
//        String id = newId();
//
//        ReservationView view = inventory.reserve(id, List.of(new StockLine(1, 4)));
//
//        assertThat(view.state()).isEqualTo(ReservationState.PENDING);
//        assertThat(view.expiresAt()).isAfter(java.time.Instant.now().plusSeconds(250));
//        assertThat(stockOf(1)).isEqualTo(6);
//    }
//
//    @Test
//    void reserveIsIdempotentPerReservationId() {
//        String id = newId();
//
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//
//        assertThat(stockOf(1)).isEqualTo(6); // deducted once, not twice
//    }
//
//    @Test
//    void duplicateLinesForTheSameProductAreMerged() {
//        inventory.reserve(newId(), List.of(new StockLine(1, 2), new StockLine(1, 3)));
//
//        assertThat(stockOf(1)).isEqualTo(5);
//    }
//
//    @Test
//    void outOfStockReportsTheActualRemainingQuantityAndChangesNothing() {
//        assertThatThrownBy(() -> inventory.reserve(newId(), List.of(new StockLine(1, 11))))
//                .isInstanceOfSatisfying(InsufficientStockException.class, e -> {
//                    assertThat(e.getProductId()).isEqualTo(1L);
//                    assertThat(e.getRemainingQuantity()).isEqualTo(10);
//                });
//
//        assertThat(stockOf(1)).isEqualTo(10);
//        assertThat(reservationRepository.count()).isZero();
//    }
//
//    @Test
//    void multiProductReservationIsAllOrNothing() {
//        // product 1 is available, product 2 (only 1 unit) is not => the whole transaction rolls back
//        assertThatThrownBy(() -> inventory.reserve(newId(), List.of(new StockLine(1, 5), new StockLine(2, 5))))
//                .isInstanceOf(InsufficientStockException.class);
//
//        assertThat(stockOf(1)).isEqualTo(10);
//        assertThat(stockOf(2)).isEqualTo(1);
//    }
//
//    @Test
//    void onlyOneRequestWinsTheLastUnit() throws Exception {
//        stockRepository.save(new Inventory(3L, 1));
//
//        int threads = 8;
//        ExecutorService pool = Executors.newFixedThreadPool(threads);
//        CountDownLatch go = new CountDownLatch(1);
//        List<Future<Boolean>> results = new ArrayList<>();
//
//        for (int i = 0; i < threads; i++) {
//            String id = newId();
//            results.add(pool.submit(() -> {
//                go.await();
//                try {
//                    inventory.reserve(id, List.of(new StockLine(3, 1)));
//                    return true;
//                } catch (InsufficientStockException e) {
//                    return false;
//                }
//            }));
//        }
//
//        go.countDown(); // release every thread at the same instant
//        long winners = 0;
//        for (Future<Boolean> result : results) {
//            if (result.get(30, TimeUnit.SECONDS)) {
//                winners++;
//            }
//        }
//        pool.shutdown();
//
//        assertThat(winners).isEqualTo(1);
//        assertThat(stockOf(3)).isZero();
//    }
//
//    @Test
//    void confirmKeepsTheStockDeductedAndIsIdempotent() {
//        String id = newId();
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//
//        assertThat(inventory.confirm(id).state()).isEqualTo(ReservationState.CONFIRMED);
//        assertThat(inventory.confirm(id).state()).isEqualTo(ReservationState.CONFIRMED);
//        assertThat(stockOf(1)).isEqualTo(6);
//    }
//
//    @Test
//    void releaseReturnsStockAndIsIdempotent() {
//        String id = newId();
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//
//        assertThat(inventory.release(id, "order_persist_failed").state()).isEqualTo(ReservationState.RELEASED);
//        assertThat(inventory.release(id, "again").state()).isEqualTo(ReservationState.RELEASED);
//
//        assertThat(stockOf(1)).isEqualTo(10); // returned exactly once
//    }
//
//    @Test
//    void aConfirmedReservationCanStillBeReleasedWhenTheOrderIsCancelled() {
//        String id = newId();
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//        inventory.confirm(id);
//
//        inventory.release(id, "order_cancelled");
//
//        assertThat(stockOf(1)).isEqualTo(10);
//    }
//
//    @Test
//    void aReleasedReservationCannotBeConfirmed() {
//        String id = newId();
//        inventory.reserve(id, List.of(new StockLine(1, 4)));
//        inventory.release(id, "x");
//
//        assertThatThrownBy(() -> inventory.confirm(id)).isInstanceOf(InvalidReservationStateException.class);
//    }
//
//    @Test
//    void unknownProductsAndReservationsAreReportedAsNotFound() {
//        assertThatThrownBy(() -> inventory.reserve(newId(), List.of(new StockLine(99, 1))))
//                .isInstanceOf(StockNotFoundException.class);
//        assertThatThrownBy(() -> inventory.release("does-not-exist", ""))
//                .isInstanceOf(ReservationNotFoundException.class);
//        assertThatThrownBy(() -> inventory.confirm("does-not-exist"))
//                .isInstanceOf(ReservationNotFoundException.class);
//    }
//
//    @Test
//    void invalidInputIsRejected() {
//        assertThatThrownBy(() -> inventory.reserve(newId(), List.of()))
//                .isInstanceOf(InvalidRequestException.class);
//        assertThatThrownBy(() -> inventory.reserve(newId(), List.of(new StockLine(1, 0))))
//                .isInstanceOf(InvalidRequestException.class);
//        assertThatThrownBy(() -> inventory.reserve("", List.of(new StockLine(1, 1))))
//                .isInstanceOf(InvalidRequestException.class);
//    }
//
//    @Test
//    void checkQuantityReportsAvailabilityWithoutSideEffects() {
//        List<AvailabilityView> result = inventory.checkQuantity(List.of(new StockLine(1, 3), new StockLine(2, 5)));
//
//        assertThat(result).extracting(AvailabilityView::sufficient).containsExactly(true, false);
//        assertThat(result.get(1).availableQuantity()).isEqualTo(1);
//        assertThat(stockOf(1)).isEqualTo(10);
//    }
//}
