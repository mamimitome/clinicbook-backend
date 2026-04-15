<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// メール認証リンクの再送信を処理するコントローラー
class EmailVerificationNotificationController extends Controller
{
    /**
     * メール認証通知を再送信する
     * すでに認証済みの場合はダッシュボードへリダイレクトする
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        // 認証済みの場合はリダイレクト
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended('/dashboard');
        }

        // メール認証リンクを送信する
        $request->user()->sendEmailVerificationNotification();

        return response()->json(['status' => 'verification-link-sent']);
    }
}
