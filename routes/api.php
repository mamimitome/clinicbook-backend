<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Sanctum認証が必要なAPIエンドポイント
// ログイン済みスタッフ（管理者・医師・受付）のみアクセス可能
Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    // 認証済みユーザー情報を返す
    return $request->user();
});
