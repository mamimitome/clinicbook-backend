<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * 休診日・休診時間帯テーブルを作成する
     */
    public function up(): void
    {
        Schema::create('blocked_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();         // クリニックID（FK）
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete(); // 医師ID（FK、特定医師の休みの場合のみ）
            $table->date('blocked_date');                                              // 休診日
            $table->time('start_time')->nullable();                                   // 部分休診の開始時刻（終日休診の場合はnull）
            $table->time('end_time')->nullable();                                     // 部分休診の終了時刻（終日休診の場合はnull）
            $table->string('reason')->nullable();                                     // 休診理由（任意）
            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('blocked_dates');
    }
};
