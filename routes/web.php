<?php

use App\Http\Controllers\ChannelController;
use App\Http\Controllers\HomeController;
use App\Http\Middleware\IgnoreRememberMe;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| 名前と URL は docs/design/permissions-api.md「ルーティング一覧」のとおり。
| 認証の処理は Fortify のコントローラに任せ、ルートだけここに書く
| （FortifyServiceProvider で Fortify::ignoreRoutes() にしている）。
|
*/

// ログイン済みならチャンネル一覧、未ログインなら auth が /login へ移す（Q-42）。
Route::get('/', HomeController::class)->middleware('auth');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware(IgnoreRememberMe::class)
        ->name('login.store');

    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware(IgnoreRememberMe::class)
        ->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/channels', [ChannelController::class, 'index'])->name('channels.index');
});
