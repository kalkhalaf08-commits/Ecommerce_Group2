package com.app_syr.inventory_service.exception;

import org.springframework.http.HttpStatus;

public class InvalidArgumentException extends BaseApiException {
    public InvalidArgumentException(String message) {
        super(message, HttpStatus.BAD_REQUEST);
    }
}
