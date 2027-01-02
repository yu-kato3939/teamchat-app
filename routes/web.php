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

    // 1件の操作は can: で判定する（入力チェックより先に動く）。見られなければ 404、権限がなければ 403。
    Route::controller(ChannelController::class)->group(function () {
        Route::get('/channels', 'index')->name('channels.index');
        Route::get('/channels/create', 'create')->name('channels.create');
        Route::post('/channels', 'store')->name('channels.store');

        Route::get('/channels/{channel}', 'show')->name('channels.show')
            ->whereNumber('channel')->can('view', 'channel');
        Route::get('/channels/{channel}/edit', 'edit')->name('channels.edit')
            ->whereNumber('channel')->can('update', 'channel');
        Route::put('/channels/{channel}', 'update')->name('channels.update')
            ->whereNumber('channel')->can('update', 'channel');
        Route::get('/channels/{channel}/delete', 'delete')->name('channels.delete')
            ->whereNumber('channel')->can('delete', 'channel');
        Route::delete('/channels/{channel}', 'destroy')->name('channels.destroy')
            ->whereNumber('channel')->can('delete', 'channel');
    });
});
