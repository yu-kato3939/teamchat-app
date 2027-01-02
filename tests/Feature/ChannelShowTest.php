<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChannelShowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private Channel $channel;

    private Channel $private;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $this->channel = Channel::createWithCreator($this->owner, ['name' => '開発', 'description' => '相談と報告', 'visibility' => 'public']);
        $this->private = Channel::createWithCreator($this->owner, ['name' => '採用', 'visibility' => 'private']);
    }

    // ---- 表示 ----

    public function test_ヘッダに名前と公開の印と説明が出て_開いているチャンネルが強調される(): void
    {
        $response = $this->actingAs($this->owner)
            ->get(route('channels.show', $this->channel))
            ->assertOk()
            ->assertSee('ch-head__name', false)
            ->assertSee('badge--public', false)
            ->assertSee('相談と報告');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/is-selected\s*" href="'.preg_quote(route('channels.show', $this->channel), '/').'"/', $html);
        $this->assertSame(1, substr_count($html, 'is-selected'));
    }

    public function test_説明が空なら説明の行を出さない(): void
    {
        $this->actingAs($this->owner)
            ->get(route('channels.show', $this->private))
            ->assertSee('badge--private', false)
            ->assertSee('ic--lock', false)
            ->assertDontSee('ch-head__desc', false);
    }

    public function test_編集と削除は作成者にだけ出て_どちらも編集の画面へ行く(): void
    {
        $edit = 'href="'.route('channels.edit', $this->channel).'"';

        $html = $this->actingAs($this->owner)->get(route('channels.show', $this->channel))->getContent();
        $this->assertSame(2, substr_count($html, $edit));

        $this->actingAs($this->other)
            ->get(route('channels.show', $this->channel))
            ->assertOk()
            ->assertDontSee($edit, false);
    }

    public function test_名前と説明の_htm_lはエスケープされる(): void
    {
        $channel = Channel::createWithCreator($this->owner, ['name' => '<b>x</b>', 'description' => '<i>y</i>', 'visibility' => 'public']);

        $this->actingAs($this->owner)
            ->get(route('channels.show', $channel))
            ->assertDontSee('<b>x</b>', false)
            ->assertDontSee('<i>y</i>', false);
    }

    // ---- 認可 ----

    public function test_公開チャンネルは作成者の行がなくても作成者以外が開ける(): void
    {
        $this->channel->members()->detach();

        $this->actingAs($this->other)->get(route('channels.show', $this->channel))->assertOk();
    }

    public function test_プライベートはメンバーなら開ける(): void
    {
        $this->private->members()->attach($this->other->id, ['created_at' => now()]);

        $this->actingAs($this->other)->get(route('channels.show', $this->private))->assertOk();
    }

    public function test_見られない人は存在しない番号と同じ404(): void
    {
        $hidden = $this->actingAs($this->other)->get("/channels/{$this->private->id}");
        $missing = $this->actingAs($this->other)->get('/channels/999999');

        $hidden->assertNotFound();
        $this->assertSame($missing->getStatusCode(), $hidden->getStatusCode());
        $this->assertSame($missing->getContent(), $hidden->getContent());
    }

    // Accept で JSON を求めると、画面ではなく例外の文が返るので、別に比べる
    public function test_jso_nを求めても_見られない人の404は存在しない番号と同じ中身になる(): void
    {
        $this->actingAs($this->other);

        foreach ([['GET', ''], ['GET', '/edit'], ['PUT', ''], ['GET', '/delete'], ['DELETE', '']] as [$method, $suffix]) {
            $hidden = $this->json($method, "/channels/{$this->private->id}{$suffix}");
            $missing = $this->json($method, "/channels/999999{$suffix}");

            $hidden->assertNotFound();
            $this->assertSame($missing->getStatusCode(), $hidden->getStatusCode());
            $this->assertSame($missing->getContent(), $hidden->getContent());
        }

        $this->assertDatabaseCount('channels', 2);
    }

    public function test_数字でない番号は404(): void
    {
        $this->actingAs($this->owner)->get('/channels/abc')->assertNotFound();
    }

    public function test_未ログインはログイン画面へ移る(): void
    {
        $this->get(route('channels.show', $this->channel))->assertRedirect(route('login'));
        $this->get('/channels/999999')->assertRedirect(route('login'));
    }
}
