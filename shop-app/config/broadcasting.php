<?php

/*
|--------------------------------------------------------------------------
| إعداد البث الفوري (WebSockets)
|--------------------------------------------------------------------------
| BROADCAST_CONNECTION=reverb يرسل الأحداث إلى خادم Reverb، الذي يدفعها للمتصفحات.
| Reverb يتحدث بروتوكول Pusher، لذلك يستخدم Laravel Echo و pusher-js في React.
*/

return [
    'default' => env('BROADCAST_CONNECTION', 'null'),

    'connections' => [
        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                // عنوان خادم Reverb من داخل شبكة Docker (Laravel يرسل الحدث إليه عبر HTTP)
                'host' => env('REVERB_HOST', 'reverb'),
                'port' => (int) env('REVERB_PORT', 8080),
                'scheme' => env('REVERB_SCHEME', 'http'),
                'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
            ],
            'client_options' => [],
        ],

        'log' => ['driver' => 'log'],
        'null' => ['driver' => 'null'],
    ],
];
