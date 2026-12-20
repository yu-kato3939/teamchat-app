<?php

namespace App\Http\Requests\Auth;

use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

/**
 * Fortify のログインの入力チェック（メールアドレスとパスワードが必須）に、日本語の文を付ける。
 * 文は screens.md「入力チェックとエラーメッセージ」の SC-01。
 */
class LoginRequest extends FortifyLoginRequest
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'メールアドレスを入力してください',
            'email.string' => 'メールアドレスを入力してください',
            'password.required' => 'パスワードを入力してください',
            'password.string' => 'パスワードを入力してください',
        ];
    }
}
