<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * 医師の週次スケジュール（診療可能時間）テーブルを作成する
     */
    public function up(): void
    {
        Schema::create('availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();  // 医師ID（FK）
            $table->tinyInteger('day_of_week')->unsigned();                    // 曜日（0=日曜〜6=土曜）
            $table->time('start_time');                                        // 診療開始時刻
            $table->time('end_time');                                          // 診療終了時刻
            $table->boolean('is_active')->default(true);                     // 有効フラグ
            $table->timestamps();

            // 同一医師の同一曜日に重複スケジュールを防ぐユニーク制約
            $table->unique(['doctor_id', 'day_of_week']);
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('availability');
    }
};
