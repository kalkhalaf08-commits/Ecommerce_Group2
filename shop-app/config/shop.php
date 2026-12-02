<?php

return [
    'login' => [
        // After this many failed logins the client is blocked...
        'max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 5),
        // ...for this many seconds.
        'block_seconds' => (int) env('LOGIN_BLOCK_SECONDS', 60),
        // Failures are counted inside this rolling window (seconds).
        'window_seconds' => (int) env('LOGIN_WINDOW_SECONDS', 300),
    ],

    'queues' => [
        'notifications' => env('NOTIFICATIONS_QUEUE', 'notifications'),
        'inventory' => env('INVENTORY_QUEUE', 'inventory'),
    ],

    'orders' => [
        // [إصلاح] مصدر واحد لقواعد حجم الطلب. يقرؤه PlaceOrderRequest، ويجب أن يطابقه MAX_LINE_QUANTITY في الواجهة.
        // أقصى كمية من المنتج الواحد في سطر واحد من الطلب.
        'max_quantity_per_line' => (int) env('ORDER_MAX_QUANTITY_PER_LINE', 10),
        // أقصى عدد أسطر (منتجات مختلفة) في الطلب الواحد.
        'max_lines' => (int) env('ORDER_MAX_LINES', 50),
    ],

    'pagination' => [
        'default' => 15,
        'max' => 100,
    ],
];
