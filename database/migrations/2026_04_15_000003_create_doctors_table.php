<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * 医師プロフィールテーブルを作成する
     */
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();          // クリニックID（FK）
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // ユーザーID（FK、ログインアカウントと紐付ける場合）
            $table->string('name');                                                     // 医師名
            $table->string('specialty');                                               // 専門科
            $table->text('bio')->nullable();                                           // 医師プロフィール（任意）
            $table->integer('appointment_duration')->default(30);                     // 1予約あたりの診察時間（分）
            $table->boolean('is_accepting_patients')->default(true);                 // 新規患者受付中フラグ
            $table->boolean('is_active')->default(true);                             // 有効フラグ
            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
