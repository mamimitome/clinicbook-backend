<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// メールアドレスが認証済みかどうかを確認するミドルウェア
// bootstrap/app.php で 'verified' エイリアスとして登録されている
class EnsureEmailIsVerified
{
    /**
     * リクエストを処理する
     * 未認証のユーザーまたはメール未確認のユーザーには409を返す
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 未ログイン、またはメールアドレス未確認の場合はエラーを返す
        if (! $request->user() ||
            ($request->user() instanceof MustVerifyEmail &&
            ! $request->user()->hasVerifiedEmail())) {
            return response()->json(['message' => 'Your email address is not verified.'], 409);
        }

        // 認証済みの場合は次のミドルウェアへ処理を渡す
        return $next($request);
    }
}
