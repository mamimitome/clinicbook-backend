<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

// スタッフアカウント新規登録を処理するコントローラー
// 注意: clinic_idはURLパラメータではなく、認証済みユーザーから取得すること（CLAUDE.mdルール4）
class RegisteredUserController extends Controller
{
    /**
     * 新規スタッフ登録リクエストを処理する
     *
     * @throws ValidationException
     */
    public function store(Request $request): Response
    {
        // 入力値のバリデーション
        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // ユーザーを作成する（パスワードはハッシュ化して保存）
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->string('password')),
        ]);

        // 登録イベントを発火する（メール認証通知などが送信される）
        event(new Registered($user));

        // 登録直後に自動ログインする
        Auth::login($user);

        return response()->noContent();
    }
}
