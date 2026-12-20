{{--
    1行入力の欄（ラベル・入力・赤字1文・補足・文字数）。
    - type="email" と required 属性は付けない。入力チェックは送信したあとにサーバーで行い、文は設計書の日本語に統一する。
    - パスワード欄は、入力エラーで戻ってきても値を戻さない（Q-35）。
    - $max を渡すと文字数の表示（`5 / 30`）が出る。入力は止めない。数えるのは app.js。
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'required' => false,
    'help' => null,
    'max' => null,
    'autocomplete' => null,
])

@php
    // 配列など、文字列でない入力は描かない（文字列にしようとすると例外になり、エラーで戻った画面が 500 になる）
    $old = old($name);
    $value = ($type === 'password' || ! is_string($old)) ? '' : $old;
    $length = mb_strlen($value);
@endphp

<div class="field @error($name) is-error @enderror">
    <label class="label" for="{{ $name }}">{{ $label }}@if ($required)<span class="req">*</span>@endif</label>
    <input class="input" id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
           @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif>
    @error($name)
        <span class="err">{{ $message }}</span>
    @enderror
    @if ((! $errors->has($name) && $help) || $max)
        <div class="field-foot">
            <span class="help">{{ $errors->has($name) ? '' : $help }}</span>
            @if ($max)
                <span class="count @if ($length > $max) is-over @endif" data-count-for="{{ $name }}" data-max="{{ $max }}">{{ $length }} / {{ $max }}</span>
            @endif
        </div>
    @endif
</div>
