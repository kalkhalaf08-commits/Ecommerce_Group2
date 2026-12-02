package com.app_syr.inventory_service.web;

import com.app_syr.inventory_service.exception.BaseApiException;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.http.converter.HttpMessageNotReadableException;
import org.springframework.web.bind.annotation.ExceptionHandler;
import org.springframework.web.bind.annotation.RestControllerAdvice;

import java.util.LinkedHashMap;
import java.util.Map;

/** يحوّل أخطاء مسارات REST إلى JSON بحالة HTTP صحيحة. أخطاء gRPC تُعالج في GrpcExceptionMapper. */
@RestControllerAdvice
public class RestExceptionHandler {

    @ExceptionHandler(BaseApiException.class)
    public ResponseEntity<Map<String, Object>> apiError(BaseApiException e) {
        return ResponseEntity.status(e.getStatus()).body(body(e.getStatus(), e.getMessage()));
    }

    @ExceptionHandler(HttpMessageNotReadableException.class)
    public ResponseEntity<Map<String, Object>> malformedJson(HttpMessageNotReadableException e) {
        return ResponseEntity.status(HttpStatus.BAD_REQUEST)
                .body(body(HttpStatus.BAD_REQUEST, "Malformed JSON body"));
    }

    private static Map<String, Object> body(HttpStatus status, String message) {
        Map<String, Object> map = new LinkedHashMap<>();
        map.put("status", status.value());
        map.put("error", status.getReasonPhrase());
        map.put("message", message);
        return map;
    }
}
