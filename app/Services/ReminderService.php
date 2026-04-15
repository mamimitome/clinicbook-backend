<?php

namespace App\Services;

use App\Models\Appointment;

// リマインド送信スケジューリングを担当するサービスクラス
// SMS（Twilio）・メール（SendGrid）の送信キューをremindersテーブルに登録する
// 送信処理の実行は SendReminders Artisanコマンドが担当する
class ReminderService
{
    /**
     * 予約に紐付くリマインドをスケジュールする
     * 予約作成・日時変更時に呼び出す
     * reminder_settingsの設定に従ってremindersレコードを作成する
     */
    public function scheduleReminders(Appointment $appointment): void
    {
        // TODO: 実装予定
        // - booking_confirmation（即時）
        // - 3_days_before
        // - 1_day_before
        // - 2_hours_before
        // SMS送信前に patient->sms_consent、メール送信前に patient->email_consent を確認すること
    }

    /**
     * 無断キャンセル（no_show）フォローアップリマインドをスケジュールする
     * markNoShow() から呼び出す
     */
    public function scheduleNoShowFollowup(Appointment $appointment): void
    {
        // TODO: 実装予定
        // - no_show_followup（フォローアップメール）
        // メール送信前に patient->email_consent を確認すること
    }

    /**
     * 指定した予約のリマインドを手動で即時送信する
     * ReminderController::sendNow() から呼び出す
     */
    public function sendNow(Appointment $appointment): void
    {
        // TODO: 実装予定
        // - pending状態のリマインドを即時送信する
        // SMS送信前に patient->sms_consent、メール送信前に patient->email_consent を確認すること
    }
}
