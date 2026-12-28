{{-- ログイン・新規登録（SC-01, SC-02）の枠。ログイン前の画面なので、上部バーはない。 --}}
@extends('layouts.base')

@section('body')
    <div class="auth">
        <div class="auth__card">
            <div class="auth__brand"><span class="brandmark">チ</span>チームチャットアプリ</div>
            <h1 class="h-display auth__title">@yield('title')</h1>
            @yield('content')
            <div class="auth__foot">@yield('foot')</div>
        </div>
    </div>
@endsection
