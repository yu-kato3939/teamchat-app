{{-- SC-03 チャンネル一覧の入れ物。見本: mockup/channels.html。チャンネルを並べるのは実装単位2。 --}}
@extends('layouts.app')

@section('title', 'チャンネル一覧')

@section('content')
    <div class="page__head">
        <div>
            <h1 class="h-title">チャンネル一覧</h1>
            <p class="t-caption">公開チャンネルは、ログインしている社員なら誰でも読み書きできます。</p>
        </div>
    </div>
@endsection
