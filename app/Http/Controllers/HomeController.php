<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class HomeController extends Controller
{
    /**
     * `/`（ルート）。ログイン済みの人だけがここに届く（未ログインは auth が /login へ移す。Q-42）。
     */
    public function __invoke(): RedirectResponse
    {
        return redirect()->route('channels.index');
    }
}
