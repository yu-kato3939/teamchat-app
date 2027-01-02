<?php

namespace App\Http\Requests\Channel;

use App\Models\Channel;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * チャンネルの作成と編集で共通の入力チェック。文は screens.md の SC-06, SC-07。
 * 可否はルートの can: で判定済み。
 */
abstract class ChannelRequest extends FormRequest
{
    private const NAME_TAKEN = 'このチャンネル名は使えません';

    /**
     * 名前の重複で、自分自身を除くためのチャンネル（作成では null）。
     */
    protected function ignoredChannel(): ?Channel
    {
        return null;
    }

    /**
     * 説明は改行を \n にそろえてから数える（Q-46）。文字列でない入力は、入力されていないのと同じにする。
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('description')) {
            return;
        }

        $description = $this->input('description');
        $this->merge([
            'description' => is_string($description) ? str_replace("\r\n", "\n", $description) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:50', $this->uniqueAmongVisible()],
            'description' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'チャンネル名を入力してください',
            'name.string' => 'チャンネル名を入力してください',
            'name.max' => 'チャンネル名は50文字以内で入力してください',
            'description.max' => '説明は200文字以内で入力してください',
        ];
    }

    /**
     * 検証をすり抜けて公開どうしの同名が UNIQUE に当たったときの文。
     *
     * @return array<string, string>
     */
    public static function nameTakenError(): array
    {
        return ['name' => self::NAME_TAKEN];
    }

    /**
     * 同じ名前は、その人に見えるチャンネルの中だけで禁じる（Q-08）。unique ルールは使わない。
     * 編集で名前を変えないときは調べない。あとから見える同名ができても、説明を直せるようにするため。
     */
    private function uniqueAmongVisible(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $ignored = $this->ignoredChannel();
            if ($ignored && $value === $ignored->name) {
                return;
            }

            $taken = Channel::visibleTo($this->user())
                ->where('name', $value)
                ->when($ignored, fn ($query) => $query->whereKeyNot($ignored->id))
                ->exists();

            if ($taken) {
                $fail(self::NAME_TAKEN);
            }
        };
    }
}
