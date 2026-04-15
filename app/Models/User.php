<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// スタッフ・医師アカウントモデル
// Sanctumのトークン認証を使用するため HasApiTokens トレイトを追加する
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * 一括代入可能なカラム
     *
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',  // 所属クリニックID（必須）
        'name',       // スタッフ名
        'email',      // メールアドレス
        'password',   // パスワード（ハッシュ）
        'role',       // 役割（admin/doctor/receptionist）
        'is_active',  // 有効フラグ
    ];

    /**
     * シリアライズ時に除外するカラム
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',       // パスワードハッシュはAPIレスポンスに含めない
        'remember_token', // ログイン記憶トークンはAPIレスポンスに含めない
    ];

    /**
     * 型キャストの定義
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', // メール認証日時をCarbonインスタンスに変換
            'password'          => 'hashed',   // パスワードを自動ハッシュ化
        ];
    }

    // =====================
    // リレーション
    // =====================

    /**
     * このユーザーが所属するクリニック
     * clinic_idは $request->user()->clinic_id から取得すること（URLパラメータ不可）
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }
}
