<?php

namespace App\Http\Requests\Channel;

use App\Models\Channel;

/**
 * 受け取るのは名前と説明だけ。公開範囲は送られても検証に含めず、無視する。
 */
class UpdateChannelRequest extends ChannelRequest
{
    protected function ignoredChannel(): ?Channel
    {
        return $this->route('channel');
    }
}
