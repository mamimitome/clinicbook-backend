<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

// パスワード再設定（新パスワード保存）を処理するコントローラー
class NewPasswordController extends Controller
{
    /**
     * 新しいパスワードへの変更リクエストを処理する
     * トークン・メール・パスワードを検証し、パスワードをリセットする
     *
     * @throws ValidationException
     */
    public function store(Request $request): JsonResponse
    {
        // 入力値のバリデーション
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // パスワードリセットを試みる
        // 成功した場合はユーザーモデルのパスワードを更新してDBに保存する
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                // 新しいパスワードをハッシュ化して保存する
                $user->forceFill([
                    'password'       => Hash::make($request->string('password')),
                    'remember_token' => Str::random(60), // 既存のセッションを無効化するためトークンを再生成する
                ])->save();

                // パスワードリセットイベントを発火する
                event(new PasswordReset($user));
            }
        );

        // リセット失敗時はエラーレスポンスを返す
        if ($status != Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['status' => __($status)]);
    }
}
