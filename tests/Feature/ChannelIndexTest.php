<?php

namespace Tests\Feature;

use App\Models\Channel;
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

    // ---- チャンネルの一覧とサイドバー ----

    private function channel(User $creator, string $name, string $visibility = 'public', ?string $description = null): Channel
    {
        return Channel::createWithCreator($creator, compact('name', 'visibility', 'description'));
    }

    /**
     * @return array{0: string, 1: string} サイドバーと、本文の HTML
     */
    private function sidebarAndMain(User $as): array
    {
        $html = $this->actingAs($as)->get(route('channels.index'))->assertOk()->getContent();

        return explode('</nav>', explode('<nav class="sidebar">', $html)[1]);
    }

    public function test_見られるチャンネルだけがサイドバーと一覧に出る(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->channel($other, '公開の場所');
        $this->channel($other, '入っている内輪', 'private')->members()->attach($me->id, ['created_at' => now()]);
        $this->channel($other, '見えない内輪', 'private');

        foreach ($this->sidebarAndMain($me) as $part) {
            $this->assertStringContainsString('公開の場所', $part);
            $this->assertStringContainsString('入っている内輪', $part);
            $this->assertStringNotContainsString('見えない内輪', $part);
        }
    }

    public function test_作成が古い順に並び_同じ時刻なら作った順になる(): void
    {
        $me = User::factory()->create();
        $this->travelTo(now()->startOfSecond());
        $this->channel($me, '二番目');
        $this->channel($me, '三番目');
        $this->travel(-1)->hours();
        $this->channel($me, '一番目');

        foreach ($this->sidebarAndMain($me) as $part) {
            $positions = array_map(fn (string $name) => strpos($part, $name), ['一番目', '二番目', '三番目']);
            $this->assertNotContains(false, $positions);
            $this->assertSame($positions, collect($positions)->sort()->values()->all());
        }
    }

    public function test_一覧には説明と作成者と公開範囲の印が出て_編集は自分が作ったチャンネルだけ(): void
    {
        $me = User::factory()->create(['name' => '佐藤 太郎']);
        $other = User::factory()->create(['name' => '鈴木 花子']);
        $mine = $this->channel($me, '開発', description: '相談と報告');
        $theirs = $this->channel($other, '全体連絡');

        $this->actingAs($me)
            ->get(route('channels.index'))
            ->assertSee('相談と報告　·　作成者：佐藤 太郎')
            // 説明が空なら、区切りの「·」も出さない（Q-33）
            ->assertSee('<div class="row__sub">作成者：鈴木 花子</div>', false)
            ->assertSee('badge--public', false)
            ->assertSee('href="'.route('channels.create').'"', false)
            ->assertSee('href="'.route('channels.edit', $mine).'"', false)
            ->assertDontSee('href="'.route('channels.edit', $theirs).'"', false)
            ->assertSee('href="'.route('channels.show', $theirs).'"', false);
    }

    public function test_見えないプライベートと同じ名前の公開とプライベートは記号で見分けられる(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->channel($other, '秘密', 'private')->members()->attach($me->id, ['created_at' => now()]);
        $this->channel($me, '秘密');

        [$sidebar] = $this->sidebarAndMain($me);

        $this->assertSame(2, substr_count($sidebar, '>秘密<'));
        $this->assertSame(1, substr_count($sidebar, 'ic--lock'));
        $this->assertSame(1, substr_count($sidebar, '<span class="sig">#</span>'));
    }

    public function test_未ログインはログイン画面へ移る(): void
    {
        $this->get(route('channels.index'))->assertRedirect(route('login'));
    }
}
