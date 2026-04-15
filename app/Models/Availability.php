<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 医師の週次スケジュール（診療可能時間帯）モデル
// day_of_week: 0=日曜〜6=土曜
class Availability extends Model
{
    use HasFactory;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'doctor_id',   // 医師ID（必須）
        'day_of_week', // 曜日（0=日〜6=土）
        'start_time',  // 診療開始時刻
        'end_time',    // 診療終了時刻
        'is_active',   // 有効フラグ
    ];

    // =====================
    // リレーション
    // =====================

    /**
     * このスケジュールが属する医師
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
