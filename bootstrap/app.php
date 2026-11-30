<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    // ルートファイルまとめ
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    // ミドルウェア
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class, // ← ここで置き換え
        ]);

        $middleware->redirectUsersTo(fn() => route('user.dashboard'));
    })
    // エラー時
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
