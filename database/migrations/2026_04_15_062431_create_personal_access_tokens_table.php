<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * Sanctumが発行するAPIトークンを保存するテーブルを作成する
     */
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');                          // トークンの所有者（User等のポリモーフィックリレーション）
            $table->text('name');                                 // トークン名（例: "mobile-app"）
            $table->string('token', 64)->unique();               // トークンのハッシュ値（64文字、一意）
            $table->text('abilities')->nullable();               // トークンの権限スコープ（JSON形式）
            $table->timestamp('last_used_at')->nullable();       // 最後に使用された日時
            $table->timestamp('expires_at')->nullable()->index(); // トークンの有効期限（任意）
            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
