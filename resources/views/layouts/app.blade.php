{{-- ログイン後の画面の枠（上部バーつき）。サイドバーは実装単位2、検索欄は実装単位6で足す。 --}}
@extends('layouts.base')

@section('body')
    <div class="app">
        <header class="topbar">
            <div class="topbar__brand"><span class="brandmark">チ</span>チームチャットアプリ</div>
            <div class="topbar__me">
                <span class="nm">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" data-prevent-double-submit>
                    @csrf
                    <button type="submit">ログアウト</button>
                </form>
            </div>
        </header>
        <div class="app__body app__body--no-sidebar">
            <main class="main main--scroll">
                <div class="page">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
@endsection
