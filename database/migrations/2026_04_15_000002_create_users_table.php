<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * スタッフ・医師アカウントテーブルおよびLaravel標準テーブルを作成する
     */
    public function up(): void
    {
        // スタッフ・医師アカウントテーブル
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();  // クリニックID（FK）
            $table->string('name');                                             // スタッフ名
            $table->string('email')->unique();                                 // メールアドレス（一意）
            $table->string('password');                                        // パスワード（ハッシュ）
            $table->enum('role', ['admin', 'doctor', 'receptionist'])
                  ->default('receptionist');                                   // 役割（管理者/医師/受付）
            $table->boolean('is_active')->default(true);                     // 有効フラグ
            $table->rememberToken();                                           // ログイン記憶トークン
            $table->timestamps();
        });

        // パスワードリセット用テーブル（Laravelフレームワーク標準）
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // セッション管理テーブル（Laravelフレームワーク標準）
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
