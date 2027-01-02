{{--
    入力の欄（ラベル・入力・赤字1文・補足・文字数）。
    - type="email" と required 属性は付けない。入力チェックは送信したあとにサーバーで行い、文は設計書の日本語に統一する。
    - パスワード欄は、入力エラーで戻ってきても値を戻さない（Q-35）。
    - $max を渡すと文字数の表示（`5 / 30`）が出る。入力は止めない。数えるのは app.js。
    - $multiline で複数行の欄になる。$value は開いたときの値（入力エラーで戻ったときは、入力した内容が優先）。
    - ラベルがない欄は、$placeholder を読み上げ用の名前にする。
--}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'required' => false,
    'help' => null,
    'max' => null,
    'autocomplete' => null,
    'multiline' => false,
    'value' => null,
    'placeholder' => null,
])

@php
    // 配列など、文字列でない入力は描かない（文字列にしようとすると例外になり、エラーで戻った画面が 500 になる）
    $old = old($name, $value);
    $current = ($type === 'password' || ! is_string($old)) ? '' : $old;
    // 改行は1文字として数える（Q-46）
    $length = mb_strlen(str_replace("\r\n", "\n", $current));
@endphp

<div class="field @error($name) is-error @enderror">
    @if ($label)
        <label class="label" for="{{ $name }}">{{ $label }}@if ($required)<span class="req">*</span>@endif</label>
    @endif
    @if ($multiline)
        <textarea class="textarea" id="{{ $name }}" name="{{ $name }}">{{ $current }}</textarea>
    @else
        <input class="input" id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}"
               @if ($placeholder) placeholder="{{ $placeholder }}" @endif
               @if (! $label) aria-label="{{ $placeholder }}" @endif
               @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif>
    @endif
    {{-- 文字数がある欄は、エラー文を補足の位置に置き、文字数と同じ行にする（mockup/channel-new.html） --}}
    @if ($max)
        <div class="field-foot">
            @error($name)
                <span class="err">{{ $message }}</span>
            @else
                <span class="help">{{ $help }}</span>
            @enderror
            <span class="count @if ($length > $max) is-over @endif" data-count-for="{{ $name }}" data-max="{{ $max }}">{{ $length }} / {{ $max }}</span>
        </div>
    @else
        @error($name)
            <span class="err">{{ $message }}</span>
        @else
            @if ($help)
                <div class="field-foot"><span class="help">{{ $help }}</span></div>
            @endif
        @enderror
    @endif
</div>
