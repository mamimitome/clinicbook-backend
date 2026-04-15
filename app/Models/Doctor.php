<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// 医師プロフィールモデル
// user_idは任意（ログインアカウントと紐付けない場合はnull）
class Doctor extends Model
{
    use HasFactory;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',              // 所属クリニックID（必須）
        'user_id',                // ログインアカウントID（任意）
        'name',                   // 医師名
        'specialty',              // 専門科
        'bio',                    // 医師プロフィール（任意）
        'appointment_duration',   // 1予約あたりの診察時間（分）
        'is_accepting_patients',  // 新規患者受付中フラグ
        'is_active',              // 有効フラグ
    ];

    // =====================
    // リレーション
    // =====================

    /**
     * この医師が所属するクリニック
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * この医師に紐付くスタッフアカウント（任意）
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この医師の週次スケジュール一覧
     */
    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class);
    }

    /**
     * この医師の予約一覧
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
