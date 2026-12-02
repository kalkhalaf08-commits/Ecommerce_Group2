<?php

return [
    /*
    | "grpc" -> real Spring Boot inventory service
    | "fake" -> in-memory stand-in (local development / tests, before Spring Boot exists)
    */
    'driver' => env('INVENTORY_DRIVER', 'grpc'),

    // gRPC endpoint of the Spring Boot inventory service (host:port).
    'host' => env('INVENTORY_GRPC_HOST', '127.0.0.1:9090'),

    // Per-call deadline in milliseconds. Exceeding it aborts the order gracefully.
    'timeout_ms' => (int) env('INVENTORY_GRPC_TIMEOUT_MS', 3000),

    // Use TLS credentials instead of an insecure channel (production).
    'tls' => (bool) env('INVENTORY_GRPC_TLS', false),
];
