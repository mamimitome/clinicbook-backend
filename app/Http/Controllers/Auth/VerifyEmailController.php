<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

// メールアドレス認証を処理するコントローラー
class VerifyEmailController extends Controller
{
    /**
     * 認証済みユーザーのメールアドレスを確認済みとしてマークする
     * 認証リンクのクリック時に呼び出される（signedミドルウェアで署名を検証する）
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        // すでに認証済みの場合はダッシュボードへリダイレクトする
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(
                config('app.frontend_url').'/dashboard?verified=1'
            );
        }

        // メールアドレスを認証済みとしてマークする
        if ($request->user()->markEmailAsVerified()) {
            // メール認証完了イベントを発火する
            event(new Verified($request->user()));
        }

        // 認証完了後はフロントエンドのダッシュボードへリダイレクトする
        return redirect()->intended(
            config('app.frontend_url').'/dashboard?verified=1'
        );
    }
}
