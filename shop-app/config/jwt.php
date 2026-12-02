<?php

return [
    /*
    | HMAC secret used to sign access tokens (HS256). Use at least 32 random bytes.
    | Generate one with:  php -r "echo bin2hex(random_bytes(32));"
    */
    'secret' => env('JWT_SECRET'),

    'algo' => 'HS256',

    // Access token lifetime in seconds.
    'ttl' => (int) env('JWT_TTL', 60),

    'issuer' => env('JWT_ISSUER', env('APP_URL', 'http://localhost')),

    // Clock skew tolerance in seconds.
    'leeway' => (int) env('JWT_LEEWAY', 5),
];
