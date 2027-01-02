{{-- ログイン後の画面の枠（上部バーとサイドバー）。検索欄は実装単位6で足す。 --}}
@extends('layouts.base')

@section('body')
    @php($openChannel = request()->route('channel'))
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
        <div class="app__body">
            <nav class="sidebar">
                <div class="side-group">チャンネル</div>
                @foreach ($sidebarChannels as $item)
                    <a class="side-item @if ($item->is($openChannel)) is-selected @endif" href="{{ route('channels.show', $item) }}">
                        <x-channel-sign :channel="$item" /><span class="nm">{{ $item->name }}</span>
                    </a>
                @endforeach
                <div class="side-foot"><a href="{{ route('channels.index') }}">チャンネル一覧を見る</a></div>
            </nav>
            @section('main')
                <main class="main main--scroll">
                    <div class="page @yield('page-class')">
                        @yield('content')
                    </div>
                </main>
            @show
        </div>
    </div>
@endsection
