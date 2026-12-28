<?php

namespace App\Actions\Fortify;

use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\AttemptToAuthenticate;

/**
 * ログインの照合。Fortify の標準との違いは、失敗の出し方だけ。
 * 標準はメールアドレス欄に英語の文を付けるが、設計書（SC-01）はパスワード欄の下に日本語1文を出す。
 */
class AuthenticateUser extends AttemptToAuthenticate
{
    /**
     * 未登録のメールアドレスでも、パスワード違いでも、同じ文にする（どちらが違うか分からないように）。
     */
    protected function throwFailedAuthenticationException($request)
    {
        throw ValidationException::withMessages([
            'password' => 'メールアドレスまたはパスワードが正しくありません',
        ]);
    }
}
