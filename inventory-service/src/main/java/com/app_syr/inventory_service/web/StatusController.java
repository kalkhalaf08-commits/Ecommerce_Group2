package com.app_syr.inventory_service.web;

import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RestController;

import java.util.Map;

/** نقطة فحص الصحة. العمليات التجارية عبر gRPC، ومسارات المخزون عبر StockController. */
@RestController
public class StatusController {

    @GetMapping("/health")
    public Map<String, String> health() {
        return Map.of("status", "UP");
    }
}
