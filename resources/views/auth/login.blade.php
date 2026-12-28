{{-- SC-01 ログイン。見本: mockup/login.html --}}
@extends('layouts.auth')

@section('title', 'ログイン')

@section('content')
    <form method="POST" action="{{ route('login.store') }}" novalidate data-prevent-double-submit>
        @csrf
        <x-field name="email" label="メールアドレス" autocomplete="username" />
        <x-field name="password" type="password" label="パスワード" autocomplete="current-password" />
        <button class="btn btn--primary btn--lg btn--block" type="submit">ログイン</button>
    </form>
@endsection

@section('foot')
    アカウントをお持ちでない方は <a href="{{ route('register') }}">新規登録</a>
@endsection
