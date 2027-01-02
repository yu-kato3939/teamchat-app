<?php

namespace App\Http\Controllers;

use App\Http\Requests\Channel\ChannelRequest;
use App\Http\Requests\Channel\DestroyChannelRequest;
use App\Http\Requests\Channel\StoreChannelRequest;
use App\Http\Requests\Channel\UpdateChannelRequest;
use App\Models\Channel;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * 可否の判定はルートの can:（ChannelPolicy）で済んでいる。
 */
class ChannelController extends Controller
{
    /**
     * チャンネル一覧（SC-03）。
     */
    public function index(Request $request): View
    {
        return view('channels.index', [
            'channels' => Channel::visibleTo($request->user())->with('creator')->oldestFirst()->get(),
        ]);
    }

    public function create(): View
    {
        return view('channels.create');
    }

    public function store(StoreChannelRequest $request): RedirectResponse
    {
        try {
            $channel = Channel::createWithCreator($request->user(), $request->validated());
        } catch (UniqueConstraintViolationException) {
            // ほぼ同時に同じ名前の公開チャンネルが作られた場合。500 にせず、検証と同じ文を出す。
            throw ValidationException::withMessages(ChannelRequest::nameTakenError());
        }

        return redirect()->route('channels.show', $channel);
    }

    /**
     * チャンネルの画面（SC-04）。いまはヘッダだけで、メッセージは実装単位4。
     */
    public function show(Channel $channel): View
    {
        return view('channels.show', ['channel' => $channel]);
    }

    public function edit(Channel $channel): View
    {
        return view('channels.edit', ['channel' => $channel]);
    }

    public function update(UpdateChannelRequest $request, Channel $channel): RedirectResponse
    {
        try {
            $channel->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(ChannelRequest::nameTakenError());
        }

        return redirect()->route('channels.show', $channel);
    }

    /**
     * 削除の確認（SC-10）。件数は実際に消える行と同じにするので、削除済みも含める（Q-13）。
     */
    public function delete(Channel $channel): View
    {
        return view('channels.delete', [
            'channel' => $channel,
            'messageCount' => $channel->messages()->whereNull('parent_id')->count(),
            'replyCount' => $channel->messages()->whereNotNull('parent_id')->count(),
        ]);
    }

    /**
     * メッセージ・返信・メンバーの行は、外部キーの連鎖削除で消える。
     */
    public function destroy(DestroyChannelRequest $request, Channel $channel): RedirectResponse
    {
        $channel->delete();

        return redirect()->route('channels.index');
    }
}
