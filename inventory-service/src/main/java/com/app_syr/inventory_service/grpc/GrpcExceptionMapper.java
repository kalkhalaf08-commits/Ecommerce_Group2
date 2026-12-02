//package com.app_syr.inventory_service.grpc;
//
//import com.app_syr.inventory_service.exception.InsufficientStockException;
//import com.app_syr.inventory_service.exception.InvalidRequestException;
//import com.app_syr.inventory_service.exception.InvalidReservationStateException;
//import com.app_syr.inventory_service.exception.ReservationConflictException;
//import com.app_syr.inventory_service.exception.ReservationNotFoundException;
//import com.app_syr.inventory_service.exception.StockNotFoundException;
//import io.grpc.Metadata;
//import io.grpc.Status;
//import io.grpc.StatusRuntimeException;
//import org.slf4j.Logger;
//import org.slf4j.LoggerFactory;
//import org.springframework.dao.DataIntegrityViolationException;
//import org.springframework.dao.TransientDataAccessException;
//import org.springframework.stereotype.Component;
//import org.springframework.transaction.CannotCreateTransactionException;
//
///**
// * Translates domain exceptions into gRPC statuses. This mapping IS the failure contract Laravel's
// * InventoryClientAdapter relies on (see proto/inventory.proto).
// */
//@Component
//public class GrpcExceptionMapper {
//
//    /** Trailing-metadata keys read by Laravel. Do not rename. */
//    public static final Metadata.Key<String> PRODUCT_ID =
//            Metadata.Key.of("product-id", Metadata.ASCII_STRING_MARSHALLER);
//    public static final Metadata.Key<String> REMAINING_QUANTITY =
//            Metadata.Key.of("remaining-quantity", Metadata.ASCII_STRING_MARSHALLER);
//
//    private static final Logger log = LoggerFactory.getLogger(GrpcExceptionMapper.class);
//
//    public StatusRuntimeException map(String rpc, Throwable error) {
//        if (error instanceof StatusRuntimeException already) {
//            return already;
//        }
//
//        if (error instanceof InsufficientStockException e) {
//            Metadata trailers = new Metadata();
//            trailers.put(PRODUCT_ID, String.valueOf(e.getProductId()));
//            trailers.put(REMAINING_QUANTITY, String.valueOf(e.getRemainingQuantity()));
//            return Status.RESOURCE_EXHAUSTED.withDescription(e.getMessage()).asRuntimeException(trailers);
//        }
//        if (error instanceof StockNotFoundException || error instanceof ReservationNotFoundException) {
//            return Status.NOT_FOUND.withDescription(error.getMessage()).asRuntimeException();
//        }
//        if (error instanceof InvalidRequestException) {
//            return Status.INVALID_ARGUMENT.withDescription(error.getMessage()).asRuntimeException();
//        }
//        if (error instanceof InvalidReservationStateException) {
//            return Status.FAILED_PRECONDITION.withDescription(error.getMessage()).asRuntimeException();
//        }
//        if (error instanceof ReservationConflictException) {
//            return Status.ALREADY_EXISTS.withDescription(error.getMessage()).asRuntimeException();
//        }
//        if (error instanceof TransientDataAccessException || error instanceof CannotCreateTransactionException) {
//            log.warn("grpc.{} transient database failure: {}", rpc, error.getMessage());
//            return Status.UNAVAILABLE.withDescription("Database busy, retry shortly").asRuntimeException();
//        }
//        if (error instanceof DataIntegrityViolationException) {
//            log.warn("grpc.{} concurrent duplicate request: {}", rpc, error.getMessage());
//            return Status.ABORTED.withDescription("Concurrent request for the same reservation").asRuntimeException();
//        }
//
//        log.error("grpc.{} unexpected failure", rpc, error);
//        return Status.INTERNAL.withDescription("Internal error").asRuntimeException();
//    }
//}
