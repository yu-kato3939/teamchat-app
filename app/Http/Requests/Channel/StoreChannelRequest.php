<?php

namespace App\Http\Requests\Channel;

use App\Models\Channel;
use Illuminate\Validation\Rule;

class StoreChannelRequest extends ChannelRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'visibility' => ['bail', 'required', Rule::in([Channel::VISIBILITY_PUBLIC, Channel::VISIBILITY_PRIVATE])],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'visibility.required' => '公開範囲を選んでください',
            'visibility.in' => '公開範囲を選んでください',
        ];
    }
}
