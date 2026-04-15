<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * SMS・メール送信キューテーブルを作成する
     * SendRemindersコマンドがscheduled_atを参照して未送信リマインダーを処理する
     */
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();  // 予約ID（FK）

            // 送信方法（SMS: Twilio / email: SendGrid）
            $table->enum('type', ['sms', 'email']);

            // 送信トリガー（CLAUDE.md定義の値のみ使用）
            $table->enum('trigger', [
                'booking_confirmation',  // 予約確認（即時）
                '3_days_before',         // 3日前
                '1_day_before',          // 前日
                '2_hours_before',        // 2時間前
                'no_show_followup',      // 無断キャンセルフォローアップ
            ]);

            // 送信ステータス（CLAUDE.md定義の値のみ使用）
            $table->enum('status', ['pending', 'sent', 'failed', 'skipped'])
                  ->default('pending');                                              // デフォルト: 送信待ち

            $table->timestamp('scheduled_at');                                      // 送信予定日時
            $table->timestamp('sent_at')->nullable();                               // 実際の送信完了日時（任意）
            $table->text('error_message')->nullable();                              // エラーメッセージ（失敗時のみ）
            $table->string('twilio_sid')->nullable();                               // TwilioメッセージSID（SMS送信後に記録）
            $table->timestamps();

            // SendRemindersコマンドが未送信リマインダーを効率的に取得するためのインデックス
            $table->index(['status', 'scheduled_at']);
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
