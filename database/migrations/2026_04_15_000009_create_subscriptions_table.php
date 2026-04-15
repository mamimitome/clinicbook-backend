<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーション実行
     * Stripe課金情報・サブスクリプション管理テーブルを作成する
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();  // クリニックID（FK）

            // 契約プラン
            $table->enum('plan', ['starter', 'growth', 'custom']);

            // サブスクリプション状態
            $table->enum('status', [
                'trialing',    // トライアル中
                'active',      // 有効
                'past_due',    // 支払い遅延
                'cancelled',   // 解約済み
            ]);

            $table->string('stripe_customer_id')->nullable();                // Stripe顧客ID（任意）
            $table->string('stripe_subscription_id')->nullable();            // StripeサブスクリプションID（任意）
            $table->timestamp('trial_ends_at')->nullable();                  // トライアル終了日時（任意）
            $table->timestamp('current_period_ends_at')->nullable();        // 現在の請求期間終了日時（任意）
            $table->timestamp('cancelled_at')->nullable();                   // 解約日時（任意）

            // SMS使用量管理（月次でリセット）
            $table->integer('sms_used_this_month')->default(0);             // 今月のSMS送信数
            $table->integer('sms_limit')->default(200);                     // 月間SMS送信上限数

            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
