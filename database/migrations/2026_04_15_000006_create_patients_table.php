<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * 患者情報テーブルを作成する
     * PIPEDA（カナダ個人情報保護法）に基づきsoftDeletesを使用し、物理削除を禁止する
     */
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();  // クリニックID（FK）
            $table->string('first_name');                                       // 名
            $table->string('last_name');                                        // 姓
            $table->string('email');                                            // メールアドレス
            $table->string('phone', 20)->nullable();                           // 電話番号（任意）
            $table->date('date_of_birth')->nullable();                         // 生年月日（任意）
            $table->enum('locale', ['en', 'fr'])->default('en');              // 言語設定（英語/フランス語）

            // PIPEDA個人情報保護法に基づく同意フラグ（SMS・メール送信前に必ず確認すること）
            $table->boolean('sms_consent')->default(false);                   // SMS受信同意
            $table->boolean('email_consent')->default(false);                 // メール受信同意
            $table->timestamp('consent_given_at')->nullable();                // 同意取得日時（任意）

            $table->string('health_card_number')->nullable();                 // 健康保険カード番号（任意）
            $table->char('province_of_health_card', 2)->nullable();          // 健康保険カード発行州コード（任意）
            $table->text('notes')->nullable();                                 // 患者メモ（任意）
            $table->timestamps();

            // PIPEDA準拠：論理削除のみ許可（deleted_atカラムを追加）
            $table->softDeletes();

            // 同一クリニック内でのメールアドレス重複防止
            $table->unique(['clinic_id', 'email']);
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
