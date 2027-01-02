<?php

namespace App\Providers;

use App\Models\Channel;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // サイドバー（F-05）はログイン後の全画面に出る。一覧と同じ条件・同じ並び。
        View::composer('layouts.app', function (ViewInstance $view) {
            $view->with('sidebarChannels', Channel::visibleTo(auth()->user())->oldestFirst()->get());
        });
    }
}
