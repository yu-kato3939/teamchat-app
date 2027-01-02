{{-- SC-10 チャンネル削除の確認。見本: mockup/channel-edit.html の確認カード。 --}}
@extends('layouts.app')

@section('title', 'チャンネル削除の確認')
@section('page-class', 'page--form')

@section('content')
    <div class="card card--danger">
        <div class="card__body">
            <h1 class="h-heading page__subtitle">「{{ $channel->name }}」を削除しますか？</h1>
            <p class="t-body t-muted page__lead">メッセージ {{ $messageCount }}件と返信 {{ $replyCount }}件も削除されます。この操作は取り消せません。確認のためチャンネル名を入力してください。</p>
            <form method="POST" action="{{ route('channels.destroy', $channel) }}" novalidate data-prevent-double-submit>
                @csrf
                @method('DELETE')
                <x-field name="confirm_name" :placeholder="$channel->name" />
                <div class="form-actions">
                    <a class="btn" href="{{ route('channels.edit', $channel) }}">やめる</a>
                    <button class="btn btn--danger-solid" type="submit">削除する</button>
                </div>
            </form>
        </div>
    </div>
@endsection
