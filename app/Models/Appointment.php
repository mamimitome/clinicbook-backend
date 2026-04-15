<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 予約本体モデル
// 予約作成前に必ず二重予約チェックを行うこと（CLAUDE.mdルール5）
// cancellation_tokenは Str::random(32) で生成すること（CLAUDE.mdルール6）
class Appointment extends Model
{
    use HasFactory;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',           // クリニックID（必須）
        'doctor_id',           // 担当医師ID（必須）
        'patient_id',          // 患者ID（必須）
        'booked_by',           // 予約作成スタッフID（患者本人予約の場合はnull）
        'appointment_at',      // 予約日時（America/Toronzoで保存）
        'duration_minutes',    // 診察時間（分）
        'status',              // ステータス（scheduled/confirmed/checked_in/completed/cancelled/no_show）
        'visit_type',          // 来院種別（new_patient/follow_up/annual_physical/urgent/other）
        'reason',              // 受診理由（任意）
        'internal_notes',      // スタッフ用内部メモ（任意）
        'cancellation_token',  // キャンセルURL用トークン（Str::random(32)で生成）
        'cancelled_at',        // キャンセル日時（任意）
        'cancelled_by',        // キャンセル実施者（任意）
    ];

    /**
     * 型キャストの定義
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appointment_at' => 'datetime', // 予約日時をCarbonインスタンスに変換（タイムゾーン処理に使用）
            'cancelled_at'   => 'datetime', // キャンセル日時をCarbonインスタンスに変換
        ];
    }

    // =====================
    // リレーション
    // =====================

    /**
     * この予約が属するクリニック
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * この予約の担当医師
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * この予約の患者
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * この予約を作成したスタッフ（任意）
     * usersテーブルを参照するが外部キー名が booked_by のため明示的に指定する
     */
    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    /**
     * この予約に紐付くリマインド一覧（SMS・メール）
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }
}
