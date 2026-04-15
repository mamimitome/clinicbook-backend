<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Stripeサブスクリプション管理コントローラー（管理画面用）
// Stripe PHP SDKを使用した課金処理を担当する（TODO: Stripe実装予定）
class SubscriptionController extends Controller
{
    /**
     * 現在の契約プランと利用状況を取得する
     * GET /api/subscription
     */
    public function show(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // TODO: Stripeサブスクリプション実装予定
        return response()->json(['message' => 'TODO: サブスクリプション情報取得']);
    }

    /**
     * Stripeチェックアウトセッションを作成する
     * POST /api/subscription/checkout
     */
    public function checkout(Request $request): JsonResponse
    {
        // TODO: Stripeチェックアウト実装予定
        return response()->json(['message' => 'TODO: チェックアウトセッション作成']);
    }

    /**
     * 契約プランを変更する
     * PATCH /api/subscription/plan
     */
    public function changePlan(Request $request): JsonResponse
    {
        // TODO: Stripeプラン変更実装予定
        return response()->json(['message' => 'TODO: プラン変更']);
    }

    /**
     * サブスクリプションを解約する
     * DELETE /api/subscription
     */
    public function cancel(Request $request): JsonResponse
    {
        // TODO: Stripe解約実装予定
        return response()->json(['message' => 'TODO: サブスクリプション解約']);
    }
}
