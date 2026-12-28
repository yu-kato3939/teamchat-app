<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;

/**
 * ログイン・登録に成功したあとの行き先は、いつもチャンネル一覧。
 * Fortify の標準は redirect()->intended() で、開こうとしていた画面に戻すが、
 * 設計書は「元の画面には戻さない」（Q-10, Q-42）。
 */
class AuthenticatedResponse implements LoginResponse, RegisterResponse
{
    public function toResponse($request)
    {
        return redirect()->route('channels.index');
    }
}
