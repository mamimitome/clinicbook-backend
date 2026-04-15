<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// アプリケーションの起動設定
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web:      __DIR__.'/../routes/web.php',     // Webルート
        api:      __DIR__.'/../routes/api.php',     // APIルート（/api プレフィックス）
        commands: __DIR__.'/../routes/console.php', // Artisanコマンドルート
        health:   '/up',                            // ヘルスチェックエンドポイント
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // APIルートにSanctumのSPAステートフル認証ミドルウェアを追加する
        // Vue 3フロントエンドからのCookieベース認証を有効にする
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        // ミドルウェアエイリアスの登録
        $middleware->alias([
            // メール認証済みチェック（route定義で 'verified' と記述して使用）
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
            // ロールベースアクセス制御（例: ->middleware('role:admin') ）
            'role'     => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
