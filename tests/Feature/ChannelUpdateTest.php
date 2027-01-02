<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ChannelUpdateTest extends TestCase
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
        $this->channel = Channel::createWithCreator($this->owner, ['name' => '開発', 'description' => '相談', 'visibility' => 'public']);
        $this->private = Channel::createWithCreator($this->owner, ['name' => '採用', 'visibility' => 'private']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function update(array $overrides = [], ?User $as = null, ?Channel $channel = null): TestResponse
    {
        $channel ??= $this->channel;

        return $this->actingAs($as ?? $this->owner)
            ->from(route('channels.edit', $channel))
            ->put(route('channels.update', $channel), array_merge(
                ['name' => '開発（改）', 'description' => '直した説明'],
                $overrides,
            ));
    }

    // ---- 表示 ----

    public function test_編集の画面はいまの値が入り_公開範囲の選択はない(): void
    {
        $this->actingAs($this->owner)
            ->get(route('channels.edit', $this->channel))
            ->assertOk()
            ->assertSee('value="開発"', false)
            ->assertSee('>相談</textarea>', false)
            ->assertSee('公開チャンネルです。公開範囲はあとから変更できません。')
            ->assertSee('href="'.route('channels.delete', $this->channel).'"', false)
            ->assertDontSee('name="visibility"', false);
    }

    public function test_プライベートの編集の画面は補足がプライベートになる(): void
    {
        $this->actingAs($this->owner)
            ->get(route('channels.edit', $this->private))
            ->assertSee('プライベートチャンネルです。公開範囲はあとから変更できません。');
    }

    // ---- 保存 ----

    public function test_作成者が保存すると名前と説明が変わりそのチャンネルが開く(): void
    {
        $this->update()->assertRedirect(route('channels.show', $this->channel));

        $this->assertDatabaseHas('channels', ['id' => $this->channel->id, 'name' => '開発（改）', 'description' => '直した説明']);
    }

    public function test_説明を空にして保存できる(): void
    {
        $this->update(['description' => ''])->assertSessionHasNoErrors();

        $this->assertNull($this->channel->fresh()->description);
    }

    public function test_公開範囲や作成者を混ぜて送っても変わらない(): void
    {
        $this->update(['visibility' => 'private', 'created_by' => $this->other->id])->assertSessionHasNoErrors();

        $fresh = $this->channel->fresh();
        $this->assertSame('public', $fresh->visibility);
        $this->assertSame($this->owner->id, $fresh->created_by);
    }

    // ---- 入力チェック ----

    public function test_自分自身の名前のままなら保存できる(): void
    {
        $this->update(['name' => '開発'])->assertSessionHasNoErrors();

        $this->assertSame('直した説明', $this->channel->fresh()->description);
    }

    public function test_あとから見える同名ができても_名前を変えなければ説明を直せる(): void
    {
        // 作成者が入っていないプライベートと同じ名前なので、相手は作れる
        Channel::createWithCreator($this->other, ['name' => '採用', 'visibility' => 'public']);

        $this->update(['name' => '採用', 'description' => '直した説明'], channel: $this->private)
            ->assertSessionHasNoErrors();

        $this->assertSame('直した説明', $this->private->fresh()->description);
    }

    public function test_ほかの見えるチャンネルと同じ名前にはできない(): void
    {
        $this->update(['name' => '採用'])
            ->assertRedirect(route('channels.edit', $this->channel))
            ->assertSessionHasErrors(['name' => 'このチャンネル名は使えません']);

        $this->assertSame('開発', $this->channel->fresh()->name);
    }

    public function test_見えないプライベートと同じ名前は付けられる(): void
    {
        Channel::createWithCreator($this->other, ['name' => '秘密', 'visibility' => 'private']);

        $this->update(['name' => '秘密'])->assertSessionHasNoErrors();

        $this->assertSame('秘密', $this->channel->fresh()->name);
    }

    public function test_名前と説明の上限と空は作成と同じ文になる(): void
    {
        $this->update(['name' => ''])->assertSessionHasErrors(['name' => 'チャンネル名を入力してください']);
        $this->update(['name' => str_repeat('あ', 51)])->assertSessionHasErrors(['name' => 'チャンネル名は50文字以内で入力してください']);
        $this->update(['description' => str_repeat('あ', 201)])->assertSessionHasErrors(['description' => '説明は200文字以内で入力してください']);

        $this->assertSame('開発', $this->channel->fresh()->name);
        $this->assertSame('相談', $this->channel->fresh()->description);
    }

    public function test_入力エラーで戻ると消した名前は空のまま(): void
    {
        $this->update(['name' => '']);

        $this->get(route('channels.edit', $this->channel))
            ->assertSee('name="name" type="text" value=""', false)
            ->assertSee('直した説明');
    }

    public function test_ほぼ同時に同じ名前の公開チャンネルができると_500ではなく入力エラーになる(): void
    {
        Channel::updating(function () {
            DB::table('channels')->insert([
                'name' => '開発（改）',
                'visibility' => 'public',
                'created_by' => $this->other->id,
            ]);
        });

        $this->update()->assertSessionHasErrors(['name' => 'このチャンネル名は使えません']);

        $this->assertSame('開発', $this->channel->fresh()->name);
    }

    // ---- 認可 ----

    public function test_作成者でない人は編集の画面も保存も403(): void
    {
        $this->actingAs($this->other)->get(route('channels.edit', $this->channel))->assertForbidden();
        $this->update(as: $this->other)->assertForbidden();

        $this->assertSame('開発', $this->channel->fresh()->name);
    }

    // 入力が正しくなくても、権限の判定が先（エラー文から中身が分からないようにする）
    public function test_権限のない人が不正な入力を送っても_403や404が先になる(): void
    {
        $this->update(['name' => ''], as: $this->other)->assertForbidden();
        $this->update(['name' => ''], as: $this->other, channel: $this->private)->assertNotFound();
    }

    public function test_見られない人は存在しない番号と同じ404(): void
    {
        foreach (['GET' => '/edit', 'PUT' => ''] as $method => $suffix) {
            $hidden = $this->actingAs($this->other)->call($method, "/channels/{$this->private->id}{$suffix}", ['name' => 'x']);
            $missing = $this->actingAs($this->other)->call($method, "/channels/999999{$suffix}", ['name' => 'x']);

            $hidden->assertNotFound();
            $this->assertSame($missing->getStatusCode(), $hidden->getStatusCode());
            $this->assertSame($missing->getContent(), $hidden->getContent());
        }

        $this->assertSame('採用', $this->private->fresh()->name);
    }

    public function test_未ログインはログイン画面へ移り変わらない(): void
    {
        $this->get(route('channels.edit', $this->channel))->assertRedirect(route('login'));
        $this->put(route('channels.update', $this->channel), ['name' => 'x'])->assertRedirect(route('login'));

        $this->assertSame('開発', $this->channel->fresh()->name);
    }
}
