<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ChannelDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private Channel $channel;

    private Channel $private;

    private Channel $kept;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $this->channel = Channel::createWithCreator($this->owner, ['name' => '開発', 'visibility' => 'public']);
        $this->private = Channel::createWithCreator($this->owner, ['name' => '採用', 'visibility' => 'private']);
        $this->kept = Channel::createWithCreator($this->owner, ['name' => '雑談', 'visibility' => 'public']);

        // 開発: メッセージ3件（うち1件は削除済み）、返信2件（うち1件は削除済み）
        $parent = $this->message($this->channel);
        $this->message($this->channel);
        $this->message($this->channel, ['deleted_at' => now()]);
        $this->message($this->channel, ['parent_id' => $parent->id]);
        $this->message($this->channel, ['parent_id' => $parent->id, 'deleted_at' => now()]);
        $this->message($this->kept);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function message(Channel $channel, array $attributes = []): Message
    {
        return Message::create($attributes + ['channel_id' => $channel->id, 'user_id' => $this->owner->id, 'body' => '本文']);
    }

    private function destroy(mixed $confirm = '開発', ?User $as = null): TestResponse
    {
        return $this->actingAs($as ?? $this->owner)
            ->from(route('channels.delete', $this->channel))
            ->delete(route('channels.destroy', $this->channel), ['confirm_name' => $confirm]);
    }

    private function assertNothingDeleted(): void
    {
        $this->assertDatabaseCount('channels', 3);
        $this->assertDatabaseCount('channel_user', 3);
        $this->assertDatabaseCount('messages', 6);
    }

    // ---- 確認の画面 ----

    public function test_確認の画面の件数には削除済みのメッセージと返信も含む(): void
    {
        $this->actingAs($this->owner)
            ->get(route('channels.delete', $this->channel))
            ->assertOk()
            ->assertSee('「開発」を削除しますか？')
            ->assertSee('メッセージ 3件と返信 2件も削除されます。')
            ->assertSee('href="'.route('channels.edit', $this->channel).'"', false);
    }

    // ---- 削除 ----

    public function test_名前が一致すると_メッセージと返信とメンバーの行も消えて一覧へ移る(): void
    {
        $this->destroy()->assertRedirect(route('channels.index'));

        $this->assertDatabaseMissing('channels', ['id' => $this->channel->id]);
        $this->assertDatabaseMissing('channel_user', ['channel_id' => $this->channel->id]);
        $this->assertDatabaseMissing('messages', ['channel_id' => $this->channel->id]);
        // ほかのチャンネルは残る
        $this->assertDatabaseCount('channels', 2);
        $this->assertDatabaseCount('channel_user', 2);
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_削除したあとのチャンネルは存在しない番号と同じ404(): void
    {
        $this->destroy();

        $deleted = $this->actingAs($this->owner)->get("/channels/{$this->channel->id}");
        $missing = $this->actingAs($this->owner)->get('/channels/999999');

        $deleted->assertNotFound();
        $this->assertSame($missing->getContent(), $deleted->getContent());
    }

    public function test_確認欄が空だと削除されない(): void
    {
        $this->destroy('')
            ->assertRedirect(route('channels.delete', $this->channel))
            ->assertSessionHasErrors(['confirm_name' => 'チャンネル名を入力してください']);

        $this->assertNothingDeleted();
    }

    public function test_名前が違うと削除されず画面に文が出る(): void
    {
        foreach (['雑談', '開', '開発x'] as $confirm) {
            $this->destroy($confirm)
                ->assertRedirect(route('channels.delete', $this->channel))
                ->assertSessionHasErrors(['confirm_name' => 'チャンネル名が一致しません']);
        }

        $this->get(route('channels.delete', $this->channel))->assertSee('チャンネル名が一致しません');
        $this->assertNothingDeleted();
    }

    // ---- 認可 ----

    public function test_作成者でない人は確認の画面も削除も403(): void
    {
        $this->actingAs($this->other)->get(route('channels.delete', $this->channel))->assertForbidden();
        $this->destroy(as: $this->other)->assertForbidden();

        $this->assertNothingDeleted();
    }

    public function test_見られない人は存在しない番号と同じ404(): void
    {
        foreach (['GET' => '/delete', 'DELETE' => ''] as $method => $suffix) {
            $hidden = $this->actingAs($this->other)->call($method, "/channels/{$this->private->id}{$suffix}", ['confirm_name' => '採用']);
            $missing = $this->actingAs($this->other)->call($method, "/channels/999999{$suffix}", ['confirm_name' => '採用']);

            $hidden->assertNotFound();
            $this->assertSame($missing->getStatusCode(), $hidden->getStatusCode());
            $this->assertSame($missing->getContent(), $hidden->getContent());
        }

        $this->assertNothingDeleted();
    }

    public function test_未ログインはログイン画面へ移り削除されない(): void
    {
        $this->get(route('channels.delete', $this->channel))->assertRedirect(route('login'));
        $this->delete(route('channels.destroy', $this->channel), ['confirm_name' => '開発'])
            ->assertRedirect(route('login'));

        $this->assertNothingDeleted();
    }
}
