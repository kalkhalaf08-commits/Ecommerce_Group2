package com.app_syr.inventory_service.grpc;

import com.app_syr.inventory_service.exception.*;
import io.grpc.Status;

import lombok.extern.slf4j.Slf4j;

import org.springframework.grpc.server.advice.GrpcAdvice;
import org.springframework.grpc.server.advice.GrpcExceptionHandler;

@GrpcAdvice
@Slf4j
public class GlobalGrpcExceptionHandler {

    @GrpcExceptionHandler
    public Status handleInsufficientStock(
            InsufficientStockException ex) {
        return Status.RESOURCE_EXHAUSTED
                .withDescription(ex.getMessage());
    }

    @GrpcExceptionHandler
    public Status handleInvalidArgument(
            InvalidArgumentException ex) {
        return Status.INVALID_ARGUMENT
                .withDescription(ex.getMessage());
    }

    @GrpcExceptionHandler
    public Status handleNotFound(
            NotFoundException ex) {
        return Status.NOT_FOUND
                .withDescription(ex.getMessage());
    }

    @GrpcExceptionHandler
    public Status handleConflict(
            ConflictException ex) {
        return Status.FAILED_PRECONDITION
                .withDescription(ex.getMessage());
    }


    @GrpcExceptionHandler
    public Status handleGlobalException(
            BaseApiException ex) {
        return Status.UNKNOWN
                .withDescription(ex.getMessage());
    }


    @GrpcExceptionHandler
    public Status handleUnexpectedException(Exception ex) {
        log.error("Unexpected error in Inventory Service", ex);
        return Status.INTERNAL
                .withDescription("Internal inventory service error");
    }


}