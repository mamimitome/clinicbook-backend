<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

// ログイン・ログアウトを処理するコントローラー
class AuthenticatedSessionController extends Controller
{
    /**
     * ログインリクエストを処理する
     * LoginRequestでバリデーションとレート制限を実施後、セッションを再生成する
     */
    public function store(LoginRequest $request): Response
    {
        // メールアドレスとパスワードで認証する
        $request->authenticate();

        // セッション固定攻撃を防ぐためセッションIDを再生成する
        $request->session()->regenerate();

        return response()->noContent();
    }

    /**
     * ログアウト処理を行う
     * セッションを無効化してCSRFトークンを再生成する
     */
    public function destroy(Request $request): Response
    {
        // Webガードからログアウトする
        Auth::guard('web')->logout();

        // セッションを無効化する
        $request->session()->invalidate();

        // CSRF攻撃を防ぐためトークンを再生成する
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
