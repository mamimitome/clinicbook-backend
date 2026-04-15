<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

// クリニック基本情報モデル
// このシステムはマルチクリニック対応のため、全データはclinic_idで分離される
class Clinic extends Model
{
    use HasFactory;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',             // クリニック名
        'address',          // 住所
        'city',             // 市区町村
        'province',         // 州コード（例: ON, BC）
        'postal_code',      // 郵便番号
        'phone',            // 電話番号
        'email',            // メールアドレス
        'timezone',         // タイムゾーン（デフォルト: America/Toronto）
        'locale',           // 言語設定（en/fr）
        'booking_url_slug', // 予約URL用スラッグ
        'is_active',        // 有効フラグ
    ];

    // =====================
    // リレーション
    // =====================

    /**
     * このクリニックに所属するスタッフ一覧
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * このクリニックに所属する医師一覧
     */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    /**
     * このクリニックの患者一覧
     */
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    /**
     * このクリニックの予約一覧
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * このクリニックのサブスクリプション情報
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * このクリニックのリマインド送信設定（1クリニック1設定）
     */
    public function reminderSetting(): HasOne
    {
        return $this->hasOne(ReminderSetting::class);
    }
}
