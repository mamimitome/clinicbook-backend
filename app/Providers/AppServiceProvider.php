<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

// アプリケーション全体のサービス登録・初期化を行うサービスプロバイダー
class AppServiceProvider extends ServiceProvider
{
    /**
     * アプリケーションサービスを登録する
     */
    public function register(): void
    {
        //
    }

    /**
     * アプリケーションサービスを初期化する
     */
    public function boot(): void
    {
        // パスワードリセットURLをフロントエンドのURLに変更する
        // Vue 3フロントエンドのリセット画面へリダイレクトさせるため
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });
    }
}
