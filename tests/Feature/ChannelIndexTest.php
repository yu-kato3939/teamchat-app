<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChannelIndexTest extends TestCase
{
    use RefreshDatabase;

    // ---- 表示 ----

    public function test_チャンネル一覧に上部バーとアプリ名と見出しが出る(): void
    {
        $user = User::factory()->create(['name' => '佐藤 太郎']);

        $this->actingAs($user)
            ->get(route('channels.index'))
            ->assertOk()
            ->assertSee('チームチャットアプリ')
            ->assertSee('佐藤 太郎')
            ->assertSee('ログアウト')
            ->assertSee('チャンネル一覧')
            // ※ で始まる注記はモックの見本のためのもので、画面には出さない
            ->assertDontSee('※');
    }

    public function test_上部バーの表示名は自分のもので_他の人の表示名は出ない(): void
    {
        User::factory()->create(['name' => '鈴木 花子']);
        $me = User::factory()->create(['name' => '佐藤 太郎']);

        $this->actingAs($me)
            ->get(route('channels.index'))
            ->assertSee('佐藤 太郎')
            ->assertDontSee('鈴木 花子');
    }

    public function test_表示名の_htm_lはエスケープされる(): void
    {
        $user = User::factory()->create(['name' => '<b>太郎</b>']);

        $this->actingAs($user)
            ->get(route('channels.index'))
            ->assertSee('&lt;b&gt;太郎&lt;/b&gt;', false)
            ->assertDontSee('<b>太郎</b>', false);
    }

    public function test_ログアウトは_pos_tのフォームで送られる(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('channels.index'))
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('method="POST"', false);
    }
}
