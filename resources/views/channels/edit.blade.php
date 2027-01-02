{{-- SC-07 チャンネルを編集する。見本: mockup/channel-edit.html。削除の確認は別の画面（SC-10）。 --}}
@extends('layouts.app')

@section('title', 'チャンネルを編集する')
@section('page-class', 'page--form')

@section('content')
    <h1 class="h-title page__title">チャンネルを編集する</h1>
    <div class="card page__block">
        <div class="card__body">
            <form method="POST" action="{{ route('channels.update', $channel) }}" novalidate data-prevent-double-submit>
                @csrf
                @method('PUT')
                <x-field name="name" label="チャンネル名" :required="true" :max="50" :value="$channel->name"
                         :help="($channel->isPublic() ? '公開' : 'プライベート').'チャンネルです。公開範囲はあとから変更できません。'" />
                <x-field name="description" label="説明" :multiline="true" :max="200" :value="$channel->description" />
                <div class="form-actions">
                    <a class="btn" href="{{ route('channels.show', $channel) }}">キャンセル</a>
                    <button class="btn btn--primary" type="submit">保存する</button>
                </div>
            </form>
        </div>
    </div>
    <h2 class="h-heading page__subtitle">チャンネルを削除する</h2>
    <div class="danger-box">
        <div class="spread">
            <div>
                <div class="t-label danger-text">このチャンネルを削除します</div>
                <div class="t-caption">メッセージと返信もすべて削除され、元に戻せません。</div>
            </div>
            <a class="btn btn--danger" href="{{ route('channels.delete', $channel) }}">削除する</a>
        </div>
    </div>
@endsection
