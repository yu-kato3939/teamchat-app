<?php

namespace App\Http\Requests\Channel;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 削除の確認欄（SC-10）。チャンネル名と一致したときだけ削除する。
 */
class DestroyChannelRequest extends FormRequest
{
    private const MISMATCH = 'チャンネル名が一致しません';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'confirm_name' => ['bail', 'required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if ($value !== $this->route('channel')->name) {
                    $fail(self::MISMATCH);
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirm_name.required' => 'チャンネル名を入力してください',
            'confirm_name.string' => 'チャンネル名を入力してください',
        ];
    }
}
