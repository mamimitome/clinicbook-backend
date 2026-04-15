<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Stripe Webhookコントローラー（認証不要）
// Stripeからのイベント通知を受け取り、サブスクリプション状態を同期する
// 署名検証はこのコントローラー内で実施する（TODO: Stripe実装予定）
class WebhookController extends Controller
{
    /**
     * Stripe Webhookイベントを処理する
     * POST /api/webhooks/stripe
     * Stripe-Signatureヘッダーで署名を検証してからイベントを処理する
     */
    public function stripe(Request $request): Response
    {
        // TODO: Stripe Webhook実装予定
        // - Stripe-Signatureヘッダーの検証
        // - invoice.payment_succeeded → sms_used_this_month リセット
        // - customer.subscription.updated → subscriptionsテーブル更新
        // - customer.subscription.deleted → cancelled に更新

        return response()->noContent();
    }
}
