<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// 患者情報モデル
// PIPEDA（カナダ個人情報保護法）に基づき、SoftDeletesを使用して物理削除を禁止する
// SMS送信前に sms_consent、メール送信前に email_consent を必ず確認すること
class Patient extends Model
{
    // SoftDeletesを必ず使用すること（PIPEDA個人情報保護法の要件）
    use HasFactory, SoftDeletes;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',               // 所属クリニックID（必須）
        'first_name',              // 名
        'last_name',               // 姓
        'email',                   // メールアドレス
        'phone',                   // 電話番号（任意）
        'date_of_birth',           // 生年月日（任意）
        'locale',                  // 言語設定（en/fr）
        'sms_consent',             // SMS受信同意フラグ（送信前に必ず確認）
        'email_consent',           // メール受信同意フラグ（送信前に必ず確認）
        'consent_given_at',        // 同意取得日時（任意）
        'health_card_number',      // 健康保険カード番号（任意）
        'province_of_health_card', // 健康保険カード発行州コード（任意）
        'notes',                   // 患者メモ（任意）
    ];

    /**
     * 型キャストの定義
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth'    => 'date',     // 生年月日をCarbonインスタンスに変換
            'consent_given_at' => 'datetime', // 同意取得日時をCarbonインスタンスに変換
            'sms_consent'      => 'boolean',  // SMS同意フラグをboolに変換
            'email_consent'    => 'boolean',  // メール同意フラグをboolに変換
        ];
    }

    // =====================
    // リレーション
    // =====================

    /**
     * この患者が所属するクリニック
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * この患者の予約一覧
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
