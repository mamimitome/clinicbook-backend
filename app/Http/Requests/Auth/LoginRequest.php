<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// ログインリクエストのバリデーションとレート制限を処理するFormRequest
class LoginRequest extends FormRequest
{
    /**
     * このリクエストを実行する権限があるか確認する
     * ログインは誰でも試行できるためtrueを返す
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーションルールを返す
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * 認証を試みる
     * 失敗した場合はレート制限カウントを増やしてエラーを投げる
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        // レート制限を超えていないか確認する
        $this->ensureIsNotRateLimited();

        // メールアドレスとパスワードで認証を試みる
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            // 認証失敗時はレート制限カウントを増やす
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // 認証成功時はレート制限カウントをリセットする
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * レート制限を超えていないか確認する
     * 5回以上失敗した場合はロックアウトイベントを発火してエラーを投げる
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        // 試行回数が5回以下であれば通過する
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        // ロックアウトイベントを発火する
        event(new Lockout($this));

        // 次に試行可能になるまでの残り秒数を取得する
        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * レート制限のスロットルキーを生成する
     * メールアドレス（小文字）とIPアドレスの組み合わせで一意のキーを作る
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->input('email')).'|'.$this->ip());
    }
}
