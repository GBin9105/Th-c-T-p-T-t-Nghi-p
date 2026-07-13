<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Laravel CORS Configuration (Laravel 11/12)
    |--------------------------------------------------------------------------
    |
    | Cấu hình này cho phép Frontend gửi Cookie/Session (Credentials)
    | và hỗ trợ cả hai luồng Login cho Admin và Client.
    |
    */

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'login',          // Luồng Admin login
        'logout',         // Luồng Admin logout
        'register',       // Luồng Admin register
        'account/login',    // Luồng Client login (Thêm mới)
        'account/logout',   // Luồng Client logout (Thêm mới)
        'account/register', // Luồng Client register (Thêm mới)
    ],

    'allowed_methods' => ['*'],

    /*
    |--------------------------------------------------------------------------
    | QUAN TRỌNG: KHÔNG ĐƯỢC ĐỂ ['*'] 
    | Khi supports_credentials là true, bạn phải liệt kê chính xác domain.
    |--------------------------------------------------------------------------
    */
    'allowed_origins' => [
        'http://localhost:3000',    // Domain của Next.js/React
        'http://127.0.0.1:3000', 
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    /*
    |--------------------------------------------------------------------------
    | BẮT BUỘC TRUE: Để trình duyệt cho phép gửi Cookie/Session ID
    |--------------------------------------------------------------------------
    */
    'supports_credentials' => true,

];