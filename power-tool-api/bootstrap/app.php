<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        App\Providers\RouteServiceProvider::class,
    ])
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->statefulApi();

        // ====== ĐĂNG KÝ ROUTE MIDDLEWARE ALIAS ======
        $middleware->alias([
            'is_admin' => \App\Http\Middleware\IsAdmin::class,
        ]);

        // Cấu hình để các request từ Frontend luôn được đính kèm cookie
        // Thường Laravel 11 đã tự xử lý khi dùng statefulApi()
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();