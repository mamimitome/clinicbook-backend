<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// ログイン中ユーザーのroleを検証するミドルウェア
//
// 使い方:
//   ->middleware('role:admin')                    // adminのみ許可
//   ->middleware('role:admin,receptionist')       // adminまたはreceptionistを許可
//
// 許可されたrole以外のアクセスには403 Forbiddenを返す
class CheckRole
{
    /**
     * リクエストを処理する
     * ルート定義で指定されたrole（カンマ区切り）に一致しない場合は403を返す
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles  許可するrole（複数指定可）
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 未ログインの場合は401を返す（通常はauth:sanctumミドルウェアが先に弾く）
        if (! $request->user()) {
            return response()->json(['message' => '認証が必要です。'], 401);
        }

        // ログイン中ユーザーのroleが許可リストに含まれているか確認する
        if (! in_array($request->user()->role, $roles, strict: true)) {
            return response()->json(['message' => 'この操作を行う権限がありません。'], 403);
        }

        // roleが一致した場合は次のミドルウェアへ処理を渡す
        return $next($request);
    }
}
