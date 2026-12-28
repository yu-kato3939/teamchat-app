<?php

namespace App\Providers;

use App\Actions\Fortify\AuthenticateUser;
use App\Actions\Fortify\CreateNewUser;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Responses\AuthenticatedResponse;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 認証のルートは routes/web.php に自前で書く。設計書のルート名・URL に合わせ、
        // 設計書にない Fortify 標準のルート（/user/confirm-password など）を出さないため。
        Fortify::ignoreRoutes();

        $this->app->singleton(LoginResponse::class, AuthenticatedResponse::class);
        $this->app->singleton(RegisterResponse::class, AuthenticatedResponse::class);
        $this->app->bind(FortifyLoginRequest::class, LoginRequest::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);

        // 標準の手順から、ログインの回数制限と2段階認証を外す（回数制限は設けない。Issue #1）。
        Fortify::authenticateThrough(fn () => [
            AuthenticateUser::class,
            PrepareAuthenticatedSession::class,
        ]);
    }
}
