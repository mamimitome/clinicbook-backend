<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

// パスワードリセットリンクの送信を処理するコントローラー
class PasswordResetLinkController extends Controller
{
    /**
     * パスワードリセットリンクの送信リクエストを処理する
     * 登録済みのメールアドレスへリセットリンクを送信する
     *
     * @throws ValidationException
     */
    public function store(Request $request): JsonResponse
    {
        // メールアドレスのバリデーション
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // パスワードリセットリンクを送信する
        // 送信結果のステータスを確認してレスポンスを返す
        $status = Password::sendResetLink(
            $request->only('email')
        );

        // 送信失敗時はエラーレスポンスを返す
        if ($status != Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['status' => __($status)]);
    }
}
