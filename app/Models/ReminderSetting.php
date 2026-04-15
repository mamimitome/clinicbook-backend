<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// リマインド送信設定モデル（1クリニック1レコード）
// ReminderController::getSettings() で firstOrCreate して使用する
class ReminderSetting extends Model
{
    use HasFactory;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',
        'send_booking_confirmation_sms',    // 予約確認SMSを送信する
        'send_booking_confirmation_email',  // 予約確認メールを送信する
        'send_3_days_before_email',         // 3日前リマインドメールを送信する
        'send_1_day_before_sms',            // 前日リマインドSMSを送信する
        'send_2_hours_before_sms',          // 2時間前リマインドSMSを送信する
        'send_noshow_followup_email',       // 無断キャンセルフォローアップメールを送信する
        'day_before_reminder_hour',         // 前日リマインドの送信時刻（0〜23）
        'sms_sender_name',                  // SMS送信者名
    ];

    /**
     * 型キャストの定義
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'send_booking_confirmation_sms'   => 'boolean',
            'send_booking_confirmation_email' => 'boolean',
            'send_3_days_before_email'        => 'boolean',
            'send_1_day_before_sms'           => 'boolean',
            'send_2_hours_before_sms'         => 'boolean',
            'send_noshow_followup_email'      => 'boolean',
        ];
    }

    // =====================
    // リレーション
    // =====================

    /**
     * この設定が属するクリニック
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }
}
