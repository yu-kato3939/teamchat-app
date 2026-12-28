<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ChannelController extends Controller
{
    /**
     * チャンネル一覧（SC-03）。いまは入れ物だけで、チャンネルを並べるのは実装単位2。
     */
    public function index(): View
    {
        return view('channels.index');
    }
}
