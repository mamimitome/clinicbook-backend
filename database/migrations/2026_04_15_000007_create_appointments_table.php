<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * 予約本体テーブルを作成する
     * 二重予約防止のためdoctor_id + appointment_atにユニーク制約を設ける
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();                   // クリニックID（FK）
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();                   // 担当医師ID（FK）
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();                 // 患者ID（FK）
            $table->foreignId('booked_by')->nullable()->constrained('users')->nullOnDelete();  // 予約を作成したスタッフID（FK、患者本人予約の場合はnull）

            $table->dateTime('appointment_at');                                                 // 予約日時（America/Torontoで保存）
            $table->integer('duration_minutes')->default(30);                                 // 診察時間（分）

            // 予約ステータス（CLAUDE.md定義の値のみ使用）
            $table->enum('status', [
                'scheduled',   // 予約済み（初期状態）
                'confirmed',   // 確認済み
                'checked_in',  // 来院済み
                'completed',   // 診察完了
                'cancelled',   // キャンセル済み
                'no_show',     // 無断キャンセル
            ])->default('scheduled');

            // 来院種別
            $table->enum('visit_type', [
                'new_patient',       // 新患
                'follow_up',         // 再診
                'annual_physical',   // 定期健診
                'urgent',            // 緊急
                'other',             // その他
            ]);

            $table->text('reason')->nullable();                                                // 受診理由（任意）
            $table->text('internal_notes')->nullable();                                       // スタッフ用内部メモ（任意）

            // キャンセルURL用トークン（Str::random(32)で生成すること）
            $table->string('cancellation_token')->unique()->nullable();

            $table->timestamp('cancelled_at')->nullable();                                    // キャンセル日時（任意）
            $table->string('cancelled_by')->nullable();                                       // キャンセル実施者（patient/staff等）
            $table->timestamps();

            // 同一医師・同一日時の二重予約を防止するユニーク制約
            $table->unique(['doctor_id', 'appointment_at']);

            // 予約一覧取得・日付絞り込みのためのインデックス
            $table->index(['clinic_id', 'appointment_at']);
            // ステータス別検索のためのインデックス
            $table->index('status');
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
