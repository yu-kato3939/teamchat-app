{{-- SC-06 チャンネルを作る。見本: mockup/channel-new.html --}}
@extends('layouts.app')

@section('title', 'チャンネルを作る')
@section('page-class', 'page--form')

@section('content')
    @php($visibility = old('visibility', \App\Models\Channel::VISIBILITY_PUBLIC))
    <h1 class="h-title page__title">チャンネルを作る</h1>
    <div class="card">
        <div class="card__body">
            <form method="POST" action="{{ route('channels.store') }}" novalidate data-prevent-double-submit>
                @csrf
                <x-field name="name" label="チャンネル名" :required="true" :max="50" />
                <x-field name="description" label="説明" :multiline="true" help="何について話す場所かを短く書きます。" :max="200" />
                <div class="field @error('visibility') is-error @enderror">
                    <span class="label" id="visibility-label">公開範囲</span>
                    <div class="radio-set" role="radiogroup" aria-labelledby="visibility-label">
                        <label class="radio">
                            <input type="radio" name="visibility" value="public" @checked($visibility === 'public')>
                            <span><span class="rt">公開</span><span class="rd">ログインしている社員なら誰でも読み書きできます。</span></span>
                        </label>
                        <label class="radio">
                            <input type="radio" name="visibility" value="private" @checked($visibility === 'private')>
                            <span><span class="rt">プライベート</span><span class="rd">追加された人だけが読み書きできます。作成者がメンバーを管理します。</span></span>
                        </label>
                    </div>
                    @error('visibility')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-actions">
                    <a class="btn" href="{{ route('channels.index') }}">キャンセル</a>
                    <button class="btn btn--primary" type="submit">作成する</button>
                </div>
            </form>
        </div>
    </div>
@endsection
