<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// リマインド（SMS・メール送信キュー）モデル
// SendRemindersコマンドがscheduled_atを参照して未送信レコードを処理する
// SMS送信前に patient->sms_consent、メール送信前に patient->email_consent を確認すること
class Reminder extends Model
{
    use HasFactory;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'appointment_id',  // 予約ID（必須）
        'type',            // 送信方法（sms/email）
        'trigger',         // 送信トリガー（booking_confirmation/3_days_before/1_day_before/2_hours_before/no_show_followup）
        'status',          // 送信ステータス（pending/sent/failed/skipped）
        'scheduled_at',    // 送信予定日時
        'sent_at',         // 実際の送信完了日時（任意）
        'error_message',   // エラーメッセージ（失敗時のみ）
        'twilio_sid',      // TwilioメッセージSID（SMS送信後に記録）
    ];

    /**
     * 型キャストの定義
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime', // 送信予定日時をCarbonインスタンスに変換
            'sent_at'      => 'datetime', // 送信完了日時をCarbonインスタンスに変換
        ];
    }

    // =====================
    // リレーション
    // =====================

    /**
     * このリマインドが属する予約
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
