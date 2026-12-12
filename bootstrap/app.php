<?php

use App\Http\Middleware\AuthenticateDeviceToken;
use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tin cậy toàn bộ proxy (Ngrok, Cloudflare, LAN Reverse Proxy) để giữ nguyên Client IP, HTTPS và không bị mất Session
        $middleware->trustProxies(at: '*');

        // Đăng ký alias middleware
        $middleware->alias([
            'role' => CheckRole::class,
            'auth.device' => AuthenticateDeviceToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
