{{-- SC-02 新規登録。見本: mockup/register.html --}}
@extends('layouts.auth')

@section('title', '新規登録')

@section('content')
    <form method="POST" action="{{ route('register.store') }}" novalidate data-prevent-double-submit>
        @csrf
        <x-field name="name" label="表示名" :required="true" help="メッセージに表示される名前です。" :max="30" autocomplete="name" />
        <x-field name="email" label="メールアドレス" :required="true" autocomplete="email" />
        <x-field name="password" type="password" label="パスワード" :required="true" help="8文字以上で入力してください。" autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" label="パスワード（確認用）" :required="true" autocomplete="new-password" />
        <button class="btn btn--primary btn--lg btn--block" type="submit">登録する</button>
    </form>
@endsection

@section('foot')
    すでにアカウントをお持ちの方は <a href="{{ route('login') }}">ログイン</a>
@endsection
