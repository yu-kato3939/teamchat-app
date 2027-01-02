{{-- SC-04 チャンネル。見本: mockup/channel-show.html。いまはヘッダだけで、メッセージと投稿欄は実装単位4。 --}}
@extends('layouts.app')

@section('title', $channel->name)

@section('main')
    <main class="main">
        <div class="ch-head">
            <div class="ch-head__main">
                <h1 class="ch-head__name"><x-channel-sign :channel="$channel" />{{ $channel->name }}</h1>
                <x-visibility-badge :channel="$channel" />
                @if ($channel->description)
                    <span class="ch-head__desc">{{ $channel->description }}</span>
                @endif
            </div>
            <div class="ch-head__acts">
                @can('update', $channel)
                    <a class="btn btn--sm" href="{{ route('channels.edit', $channel) }}"><svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M11 2.6 13.4 5 5.4 13H3v-2.4z"/></svg>編集</a>
                @endcan
                @can('delete', $channel)
                    <a class="btn btn--sm btn--danger" href="{{ route('channels.edit', $channel) }}"><svg class="ic" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.6 8.5h5.8l.6-8.5"/></svg>削除</a>
                @endcan
            </div>
        </div>
    </main>
@endsection
