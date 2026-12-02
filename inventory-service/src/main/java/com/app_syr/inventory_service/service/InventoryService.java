package com.app_syr.inventory_service.service;

import com.app_syr.inventory_service.dto.InventoryAvailability;
import com.app_syr.inventory_service.dto.ProductItem;
import com.app_syr.inventory_service.dto.ReservationRequest;
import com.app_syr.inventory_service.dto.ReservationResponse;
import com.app_syr.inventory_service.entity.*;
import com.app_syr.inventory_service.exception.*;
import com.app_syr.inventory_service.repository.InventoryItemRepository;
import com.app_syr.inventory_service.repository.InventoryReservationItemRepository;
import com.app_syr.inventory_service.repository.InventoryReservationRepository;
import com.app_syr.inventory_service.utils.ReservationStatus;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.http.HttpStatus;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import java.time.Clock;
import java.time.Duration;
import java.time.LocalDateTime;
import java.util.*;
import java.util.function.Function;
import java.util.stream.Collectors;

@Service
public class InventoryService {

    private static final Logger log = LoggerFactory.getLogger(InventoryService.class);

    private final InventoryItemRepository inventoryItemRepository;
    private final InventoryReservationRepository inventoryReservationRepository;
    private final InventoryReservationItemRepository inventoryReservationItemRepository;
    private final Clock clock;
    private final Duration reservationTtl = Duration.ofMinutes(5);
    public InventoryService(InventoryItemRepository inventoryItemRepository,
                            InventoryReservationRepository inventoryReservationRepository,
                            InventoryReservationItemRepository inventoryReservationItemRepository,
                            Clock clock) {
        this.inventoryItemRepository = inventoryItemRepository;
        this.inventoryReservationRepository = inventoryReservationRepository;
        this.inventoryReservationItemRepository = inventoryReservationItemRepository;
        this.clock = clock;
    }

    @Transactional(readOnly = true)
    public List<InventoryAvailability> getAvailability(
            Collection<UUID> productIds) {
        if (productIds == null || productIds.isEmpty()) {
            throw new InvalidArgumentException(
                    "Product IDs cannot be empty"
            );
        }
        List<UUID> ids = productIds.stream()
                .distinct()
                .sorted()
                .toList();
        List<InventoryItem> items =
                inventoryItemRepository.findAllById(ids);
        if (items.size() != ids.size()) {
            throw new NotFoundException(
                    "One or more inventory items were not found"
            );
        }
        return items.stream()
                .map(item -> new InventoryAvailability(
                        item.getProductId(),
                        item.getOnHand(),
                        item.getReserved()
                ))
                .toList();
    }

    @Transactional
    public ReservationResponse reserve(ReservationRequest request) {
        Optional<InventoryReservation> reservation = inventoryReservationRepository.findByIdempotencyKey(request.idempotencyKey());
        if (reservation.isPresent()) {
            return ReservationResponse.fromEntity(reservation.get());
        }
        List<UUID> productIds = request.items()
                .stream()
                .map(ProductItem::productId)
                .sorted()
                .toList();
        List<InventoryItem> items = inventoryItemRepository.findAllByIdForUpdate(productIds);
        if (items.size() != productIds.size()) {
            throw new NotFoundException(
                    "One or more inventory items were not found"
            );
        }
        Map<UUID, InventoryItem> inventoryMap =
                items.stream()
                        .collect(Collectors.toMap(
                                InventoryItem::getProductId,
                                Function.identity()
                        ));
        for (ProductItem item : request.items()) {
            InventoryItem inventoryItem = inventoryMap.get(item.productId());
            if (inventoryItem.getAvailableQuantity() < item.quantity()) {
                throw new InsufficientStockException();
            }
        }
        LocalDateTime now = LocalDateTime.now(clock);
        InventoryReservation inventoryReservation = new InventoryReservation();
        inventoryReservation.setOrderId(request.orderId());
        inventoryReservation.setIdempotencyKey(request.idempotencyKey());
        inventoryReservation.setExpiresAt(now.plus(reservationTtl));
        inventoryReservation.setStatus(ReservationStatus.RESERVED);
        for (ProductItem item : request.items()) {
            InventoryItem inventoryItem = inventoryMap.get(item.productId());
            inventoryItem.setReserved(inventoryItem.getReserved() + item.quantity());
            InventoryReservationItem reservationItem = new InventoryReservationItem();
            reservationItem.setProductId(item.productId());
            reservationItem.setQuantity(item.quantity());
            inventoryReservation.addItem(reservationItem);
        }
        InventoryReservation saved = inventoryReservationRepository.save(inventoryReservation);
        return ReservationResponse.fromEntity(saved);
    }

    @Transactional
    public ReservationResponse confirm(UUID reservationId){
        InventoryReservation reservation = inventoryReservationRepository.findByIdForUpdate(reservationId)
                .orElseThrow(() -> new NotFoundException("Reservation not found"));
        if (reservation.getStatus() == ReservationStatus.CONFIRMED) {
            return ReservationResponse.fromEntity(reservation);
        }
        if (reservation.getStatus() != ReservationStatus.RESERVED) {
            throw new ConflictException("Reservation is not in a valid state for confirmation");
        }
        LocalDateTime now  = now();
        if (now.isAfter(reservation.getExpiresAt())) {
            releaseReservedItems(reservation);
            reservation.setStatus(ReservationStatus.RELEASED);
            return ReservationResponse.fromEntity(reservation);
        }
        Map<UUID, InventoryItem> inventoryMap =
                lockReservationInventory(reservation);
        for (InventoryReservationItem line : reservation.getItems()) {
            InventoryItem item = inventoryMap.get(line.getProductId());
            if (item.getReserved() < line.getQuantity()
                    || item.getOnHand() < line.getQuantity()) {
                throw new BaseApiException(
                        "Inventory data inconsistency for product",HttpStatus.INTERNAL_SERVER_ERROR
                );
            }
        }
        for (InventoryReservationItem line : reservation.getItems()) {
            InventoryItem item = inventoryMap.get(line.getProductId());
            item.setOnHand(item.getOnHand() - line.getQuantity());
            item.setReserved(item.getReserved() - line.getQuantity());
        }
        reservation.setStatus(ReservationStatus.CONFIRMED);
        return ReservationResponse.fromEntity(reservation);
    }

    @Transactional
    public ReservationResponse releaseReservation(UUID reservationId) {
        InventoryReservation reservation = inventoryReservationRepository.findByIdForUpdate(reservationId)
                .orElseThrow(() -> new NotFoundException("Reservation not found"));
        if (reservation.getStatus() == ReservationStatus.RELEASED
                || reservation.getStatus() == ReservationStatus.EXPIRED) {
            return ReservationResponse.fromEntity(reservation);
        }
        if (reservation.getStatus() == ReservationStatus.CONFIRMED) {
            throw new ConflictException("Reservation is not in a valid state for release");
        }
        releaseReservedItems(reservation);
        if (now().isAfter(reservation.getExpiresAt())) {
            reservation.setStatus(ReservationStatus.EXPIRED);
        } else {
            reservation.setStatus(ReservationStatus.RELEASED);
        }
        return ReservationResponse.fromEntity(reservation);
    }

    @Transactional
    public void increaseStock(UUID productId,long quantity){
        if (quantity <= 0) {
            throw new InvalidArgumentException("Quantity must be positive");
        }
        InventoryItem item = inventoryItemRepository.findAllByIdForUpdate(List.of(productId))
                .stream()
                .findFirst()
                .orElseThrow(() -> new NotFoundException("Product not found"));
        item.setOnHand(item.getOnHand() + quantity);
    }

    @Transactional
    public void decreaseStock(UUID productId,long quantity){
        if (quantity <= 0) {
            throw new InvalidArgumentException("Quantity must be positive");
        }
        InventoryItem item = inventoryItemRepository.findAllByIdForUpdate(List.of(productId))
                .stream()
                .findFirst()
                .orElseThrow(() -> new NotFoundException("Product not found"));
        if (item.getOnHand() < quantity) {
            throw new InsufficientStockException();
        }
        item.setOnHand(item.getOnHand() - quantity);
    }

    @Transactional
    public void addInventoryItem(UUID productId, long quantity) {
        if (quantity < 0) {
            throw new InvalidArgumentException("Quantity must be non-negative");
        }
        if (inventoryItemRepository.existsById(productId)){
            throw new ConflictException("Product already exists");
        }
        InventoryItem inventoryItem = new InventoryItem();
        inventoryItem.setProductId(productId);
        inventoryItem.setOnHand(quantity);
        inventoryItem.setReserved(0L);
        inventoryItemRepository.save(inventoryItem);
    }

    @Transactional
    public void removeInventoryItem(UUID productId) {
        InventoryItem item = inventoryItemRepository.findAllByIdForUpdate(List.of(productId))
                .stream()
                .findFirst()
                .orElseThrow(() -> new NotFoundException("Product not found"));
        if (item.getReserved() > 0) {
            throw new ConflictException("Cannot remove product with existing reservations");
        }
        inventoryItemRepository.delete(item);
    }


    private void releaseReservedItems(InventoryReservation reservation) {
        Map<UUID, InventoryItem> inventoryMap = lockReservationInventory(reservation);
        for (InventoryReservationItem item : reservation.getItems()) {
            InventoryItem inventoryItem = inventoryMap.get(item.getProductId());
            if (inventoryItem.getReserved() < item.getQuantity()) {
                throw new BaseApiException("Reserved quantity inconsistency" ,HttpStatus.INTERNAL_SERVER_ERROR);
            }
        }
        for (InventoryReservationItem line : reservation.getItems()) {
            InventoryItem item = inventoryMap.get(line.getProductId());
            item.setReserved(
                    item.getReserved() - line.getQuantity()
            );
        }
    }

    private Map<UUID, InventoryItem> lockReservationInventory(
            InventoryReservation reservation) {

        List<UUID> variantIds = reservation.getItems()
                .stream()
                .map(InventoryReservationItem::getProductId)
                .distinct()
                .sorted()
                .toList();
        List<InventoryItem> items =
                inventoryItemRepository.findAllByIdForUpdate(variantIds);
        if (items.size() != variantIds.size()) {
            throw new NotFoundException("Some inventory item not found");
        }

        return items.stream()
                .collect(Collectors.toMap(
                        InventoryItem::getProductId,
                        Function.identity()
                ));
    }


    private LocalDateTime now(){
        return LocalDateTime.now(clock);
    }






//    public void reserve()
//    private final ReservationRepository reservations;
//    private final ProductStockRepository stockRepository;
//    private final StockLedger ledger;
//    private final Clock clock;
//    private final Duration reservationTtl;
//
//    public InventoryService(ReservationRepository reservations,
//                            ProductStockRepository stockRepository,
//                            StockLedger ledger,
//                            Clock clock,
//                            @Value("${inventory.reservation.ttl:PT5M}") Duration reservationTtl) {
//        this.reservations = reservations;
//        this.stockRepository = stockRepository;
//        this.ledger = ledger;
//        this.clock = clock;
//        this.reservationTtl = reservationTtl;
//    }
//
//    /** Read-only availability check: no locks, no side effects. */
//    @Transactional(readOnly = true)
//    public List<AvailabilityView> checkQuantity(List<StockLine> rawLines) {
//        Map<Long, Integer> lines = StockLines.merge(rawLines);
//        Map<Long, Inventory> rows = ledger.readAll(lines.keySet());
//
//        List<AvailabilityView> result = new ArrayList<>();
//        lines.forEach((productId, requested) ->
//                result.add(new AvailabilityView(productId, requested, rows.get(productId).getQuantity())));
//        return result;
//    }
//
//    /**
//     * Holds stock for an order (all lines or none). Idempotent per reservation id.
//     *
//     * Race safety: the stock rows are read with SELECT ... FOR UPDATE. If N requests arrive at the same
//     * millisecond for the last unit, they serialize on that row lock; the first one decrements it and
//     * commits, every other one then reads quantity 0 and fails with InsufficientStockException.
//     */
//    @Transactional
//    public ReservationView reserve(String reservationId, List<StockLine> rawLines) {
//        String id = requireReservationId(reservationId);
//        Map<Long, Integer> lines = StockLines.merge(rawLines);
//
//        // Plain (non-locking) read: locking a non-existent key would take an InnoDB gap lock.
//        Optional<Reservation> existing = reservations.findById(id);
//        if (existing.isPresent()) {
//            Reservation reservation = existing.get();
//            if (reservation.getState().isActive()) {
//                return ReservationView.of(reservation); // retry of an already-applied request
//            }
//            throw new ReservationConflictException(id, reservation.getState());
//        }
//
//        Map<Long, Inventory> rows = ledger.lockAll(lines.keySet());
//
//        for (Map.Entry<Long, Integer> line : lines.entrySet()) {
//            int available = rows.get(line.getKey()).getQuantity();
//            if (available < line.getValue()) {
//                // Thrown while the rows are still locked => the number reported is the true remaining stock.
//                throw new InsufficientStockException(line.getKey(), available);
//            }
//        }
//
//        lines.forEach((productId, quantity) -> rows.get(productId).decrease(quantity));
//
//        Instant now = clock.instant();
//        Reservation reservation = new Reservation(id, now, now.plus(reservationTtl));
//        lines.forEach(reservation::addItem);
//        reservations.save(reservation);
//
//        log.info("reservation.created id={} items={} expiresAt={}", id, lines, reservation.getExpiresAt());
//        return ReservationView.of(reservation);
//    }
//
//    /** PENDING -> CONFIRMED (stops the TTL). Idempotent. */
//    @Transactional
//    public ReservationView confirm(String reservationId) {
//        Reservation reservation = lockReservation(requireReservationId(reservationId));
//
//        switch (reservation.getState()) {
//            case PENDING -> {
//                reservation.confirm(clock.instant());
//                log.info("reservation.confirmed id={}", reservation.getId());
//            }
//            case CONFIRMED -> {
//                // already confirmed: nothing to do
//            }
//            default -> throw new InvalidReservationStateException(reservation.getId(), reservation.getState(), "confirmed");
//        }
//        return ReservationView.of(reservation);
//    }
//
//    /**
//     * Compensating transaction: returns the held items to stock. Valid for PENDING and CONFIRMED
//     * reservations (a cancelled order releases a confirmed one). Idempotent for RELEASED / EXPIRED.
//     */
//    @Transactional
//    public ReservationView release(String reservationId, String reason) {
//        Reservation reservation = lockReservation(requireReservationId(reservationId));
//
//        if (reservation.getState().isActive()) {
//            ledger.restore(reservation);
//            reservation.markReleased(clock.instant(), reason);
//            log.info("reservation.released id={} reason={}", reservation.getId(), reason);
//        }
//        return ReservationView.of(reservation);
//    }
//
//    /**
//     * Admin operation: sets the AVAILABLE quantity of a product (creating its stock row if it has none).
//     * Takes the same row lock as reservations, so it can never interleave with a reserve/release.
//     */
//    @Transactional
//    public StockView setStock(long productId, int quantity) {
//        if (productId <= 0) {
//            throw new InvalidRequestException("product_id must be positive");
//        }
//        if (quantity < 0) {
//            throw new InvalidRequestException("quantity must be zero or positive");
//        }
//
//        List<Inventory> rows = stockRepository.findAllForUpdate(List.of(productId));
//        Inventory row;
//        if (rows.isEmpty()) {
//            row = stockRepository.save(new Inventory(productId, quantity));
//        } else {
//            row = rows.get(0);
//            row.setQuantity(quantity);
//        }
//
//        log.info("stock.set product={} quantity={}", productId, quantity);
//        return new StockView(row.getProductId(), row.getQuantity());
//    }
//
//    @Transactional(readOnly = true)
//    public List<StockView> listStock() {
//        return stockRepository.findAll().stream()
//                .map(row -> new StockView(row.getProductId(), row.getQuantity()))
//                .sorted(java.util.Comparator.comparingLong(StockView::productId))
//                .toList();
//    }
//
//    private Reservation lockReservation(String id) {
//        // existsById first: a locking read of a missing key would take a gap lock (see ReservationRepository).
//        if (!reservations.existsById(id)) {
//            throw new ReservationNotFoundException(id);
//        }
//        return reservations.findByIdForUpdate(id).orElseThrow(() -> new ReservationNotFoundException(id));
//    }
//
//    private static String requireReservationId(String reservationId) {
//        if (reservationId == null || reservationId.isBlank() || reservationId.length() > 36) {
//            throw new InvalidRequestException("reservation_id is required (max 36 characters)");
//        }
//        return reservationId;
//    }
}
