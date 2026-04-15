<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * クリニックごとのリマインド送信設定テーブルを作成する
     * clinic_idにユニーク制約を設け、1クリニック1設定レコードを保証する
     */
    public function up(): void
    {
        Schema::create('reminder_settings', function (Blueprint $table) {
            $table->id();
            // clinic_idにユニーク制約（1クリニックにつき1設定レコードのみ）
            $table->foreignId('clinic_id')->unique()->constrained()->cascadeOnDelete();

            // 各リマインドの送信ON/OFFフラグ
            $table->boolean('send_booking_confirmation_sms')->default(true);    // 予約確認SMSを送信する
            $table->boolean('send_booking_confirmation_email')->default(true);  // 予約確認メールを送信する
            $table->boolean('send_3_days_before_email')->default(true);        // 3日前リマインドメールを送信する
            $table->boolean('send_1_day_before_sms')->default(true);           // 前日リマインドSMSを送信する
            $table->boolean('send_2_hours_before_sms')->default(true);         // 2時間前リマインドSMSを送信する
            $table->boolean('send_noshow_followup_email')->default(false);     // 無断キャンセルフォローアップメールを送信する（デフォルト無効）

            // 前日リマインドの送信時刻（24時間表記、デフォルト18時=午後6時）
            $table->tinyInteger('day_before_reminder_hour')->default(18);

            $table->string('sms_sender_name')->default('Clinic');              // SMS送信者名（受信者に表示される名前）

            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('reminder_settings');
    }
};
