package com.app_syr.inventory_service.exception;

import org.springframework.http.HttpStatus;

import java.util.Map;
import java.util.UUID;

public class InsufficientStockException extends BaseApiException {
    public InsufficientStockException() {
        super("Insufficient stock for provided product",
                HttpStatus.BAD_REQUEST
                );
    }

}
