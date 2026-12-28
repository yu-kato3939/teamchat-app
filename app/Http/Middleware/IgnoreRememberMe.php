<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 「ログイン状態を保つ」は作らない（data.md「users」。remember_token の列もない）。
 * 登録・ログインに remember が付いて送られても、Fortify に渡さない。
 * 渡すと、記憶用の Cookie を5年ぶん発行してしまう。
 */
class IgnoreRememberMe
{
    public function handle(Request $request, Closure $next): Response
    {
        // フォームの値も URL の末尾（?remember=1）も、この値が先に読まれる
        $request->merge(['remember' => false]);

        return $next($request);
    }
}
