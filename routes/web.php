<?php

use Illuminate\Support\Facades\Route;

// APIモードのため、Webルートはバージョン確認用のみ
Route::get('/', function () {
    return ['Laravel' => app()->version()];
});

// 認証ルートを読み込む（登録・ログイン・パスワードリセット・メール認証）
require __DIR__.'/auth.php';
