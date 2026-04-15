<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * クリニック基本情報テーブルを作成する
     */
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name');                                          // クリニック名
            $table->string('address');                                       // 住所
            $table->string('city');                                          // 市区町村
            $table->char('province', 2);                                     // 州コード（例: ON, BC）
            $table->string('postal_code', 10);                               // 郵便番号
            $table->string('phone', 20);                                     // 電話番号
            $table->string('email')->unique();                               // メールアドレス（一意）
            $table->string('timezone')->default('America/Toronto');          // タイムゾーン（デフォルト: トロント）
            $table->enum('locale', ['en', 'fr'])->default('en');            // 言語設定（英語/フランス語）
            $table->string('booking_url_slug')->unique();                    // 予約URL用スラッグ（一意）
            $table->boolean('is_active')->default(true);                    // 有効フラグ
            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
