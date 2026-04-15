<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 休診日・部分休診モデル
// doctor_id が null の場合はクリニック全体の休診
// start_time / end_time が null の場合は終日休診
class BlockedDate extends Model
{
    use HasFactory;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',    // クリニックID（必須）
        'doctor_id',    // 医師ID（null=クリニック全体の休診）
        'blocked_date', // 休診日
        'start_time',   // 部分休診の開始時刻（null=終日）
        'end_time',     // 部分休診の終了時刻（null=終日）
        'reason',       // 休診理由（任意）
    ];

    /**
     * 型キャストの定義
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'blocked_date' => 'date', // 休診日をCarbonインスタンスに変換
        ];
    }

    // =====================
    // リレーション
    // =====================

    /**
     * この休診日が属するクリニック
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * この休診日の対象医師（クリニック全体の場合はnull）
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
