<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ChannelCreateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => '佐藤 太郎']);
        $this->other = User::factory()->create(['name' => '鈴木 花子']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function store(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->user)
            ->from(route('channels.create'))
            ->post(route('channels.store'), array_merge(
                ['name' => '受け入れ確認', 'description' => '確認の場所', 'visibility' => 'public'],
                $overrides,
            ));
    }

    // ---- 表示 ----

    public function test_作成の画面は公開が選ばれた状態で開く(): void
    {
        $this->actingAs($this->user)
            ->get(route('channels.create'))
            ->assertOk()
            ->assertSee('チャンネルを作る')
            ->assertSee('何について話す場所かを短く書きます。')
            ->assertSee('value="public" checked', false)
            ->assertDontSee('value="private" checked', false)
            ->assertSee('0 / 50')
            ->assertSee('0 / 200')
            ->assertSee('data-prevent-double-submit', false);
    }

    // ---- 作成 ----

    public function test_公開でもプライベートでも作ると作成者の行が1行できる(): void
    {
        foreach (['public' => '公開の場所', 'private' => '内輪の場所'] as $visibility => $name) {
            $response = $this->store(['name' => $name, 'visibility' => $visibility]);

            $channel = Channel::where('name', $name)->firstOrFail();
            $response->assertRedirect(route('channels.show', $channel));
            $this->assertSame($visibility, $channel->visibility);
            $this->assertSame($this->user->id, $channel->created_by);
            $this->assertSame([$this->user->id], $channel->members->pluck('id')->all());
        }

        $this->assertDatabaseCount('channel_user', 2);
    }

    public function test_作成者はログイン中の本人になり_created_byを送っても変えられない(): void
    {
        $this->store(['created_by' => $this->other->id, 'user_id' => $this->other->id]);

        $this->assertDatabaseHas('channels', ['name' => '受け入れ確認', 'created_by' => $this->user->id]);
        $this->assertDatabaseHas('channel_user', ['user_id' => $this->user->id]);
        $this->assertDatabaseMissing('channel_user', ['user_id' => $this->other->id]);
    }

    public function test_説明が空でも作れる(): void
    {
        $this->store(['description' => ''])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('channels', ['name' => '受け入れ確認', 'description' => null]);
    }

    public function test_未ログインで作成を送るとログイン画面へ移り何も作られない(): void
    {
        $this->get(route('channels.create'))->assertRedirect(route('login'));
        $this->post(route('channels.store'), ['name' => '受け入れ確認', 'visibility' => 'public'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('channels', 0);
    }

    // ---- 入力チェック ----

    public function test_名前は50字で通り51字だとエラーになる(): void
    {
        $this->store(['name' => str_repeat('あ', 50)])->assertSessionHasNoErrors();

        $this->store(['name' => str_repeat('い', 51)])
            ->assertRedirect(route('channels.create'))
            ->assertSessionHasErrors(['name' => 'チャンネル名は50文字以内で入力してください']);

        $this->assertDatabaseCount('channels', 1);
    }

    public function test_名前が空や空白と改行だけだとエラーになり画面に文が出る(): void
    {
        foreach (['', "  　\r\n  "] as $name) {
            $this->store(['name' => $name])
                ->assertRedirect(route('channels.create'))
                ->assertSessionHasErrors(['name' => 'チャンネル名を入力してください']);
        }

        $this->get(route('channels.create'))->assertSee('チャンネル名を入力してください');
        $this->assertDatabaseCount('channels', 0);
        $this->assertDatabaseCount('channel_user', 0);
    }

    public function test_文字数がある欄のエラー文は_文字数と同じ行に出る(): void
    {
        $this->store(['name' => '']);

        $html = $this->get(route('channels.create'))->getContent();

        $this->assertMatchesRegularExpression(
            '/<div class="field-foot">\s*<span class="err">チャンネル名を入力してください<\/span>\s*<span class="count/u',
            $html,
        );
    }

    public function test_説明は200字で通り201字だとエラーになる(): void
    {
        $this->store(['description' => str_repeat('あ', 200)])->assertSessionHasNoErrors();

        $this->store(['name' => '別の名前', 'description' => str_repeat('あ', 201)])
            ->assertSessionHasErrors(['description' => '説明は200文字以内で入力してください']);

        $this->assertDatabaseCount('channels', 1);
    }

    public function test_改行を含む説明は改行を1字と数え_200字なら通って改行は_l_fで保存される(): void
    {
        $this->store(['description' => str_repeat('あ', 100)."\r\n".str_repeat('い', 99)])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            str_repeat('あ', 100)."\n".str_repeat('い', 99),
            Channel::firstOrFail()->description,
        );
    }

    public function test_公開範囲が空や公開とプライベート以外だとエラーになる(): void
    {
        foreach (['', 'secret', ['public']] as $visibility) {
            $this->store(['visibility' => $visibility])
                ->assertRedirect(route('channels.create'))
                ->assertSessionHasErrors(['visibility' => '公開範囲を選んでください']);
        }

        $this->get(route('channels.create'))->assertOk()->assertSee('公開範囲を選んでください');
        $this->assertDatabaseCount('channels', 0);
    }

    public function test_入力エラーで戻ると入力した内容が残る(): void
    {
        $this->store(['name' => '', 'description' => '残ってほしい説明', 'visibility' => 'private']);

        $this->get(route('channels.create'))
            ->assertSee('残ってほしい説明')
            ->assertSee('value="private" checked', false);
    }

    public function test_文字列でない入力でも500にならない(): void
    {
        $this->store(['name' => ['a'], 'description' => ['b']])
            ->assertSessionHasErrors(['name' => 'チャンネル名を入力してください']);

        $this->get(route('channels.create'))->assertOk();
        $this->assertDatabaseCount('channels', 0);
    }

    // ---- 名前の重複 ----

    public function test_見える公開チャンネルや自分が入っているプライベートと同じ名前は作れない(): void
    {
        Channel::createWithCreator($this->other, ['name' => '開発', 'visibility' => 'public']);
        $joined = Channel::createWithCreator($this->other, ['name' => '採用', 'visibility' => 'private']);
        $joined->members()->attach($this->user->id, ['created_at' => now()]);

        foreach (['開発', '採用'] as $name) {
            $this->store(['name' => $name])
                ->assertRedirect(route('channels.create'))
                ->assertSessionHasErrors(['name' => 'このチャンネル名は使えません']);
        }

        $this->assertDatabaseCount('channels', 2);
    }

    // 「同じ名前」の決め方は想定（Q-40）。照合順序に任せている。
    public function test_大文字小文字だけが違う名前は作れない(): void
    {
        Channel::createWithCreator($this->other, ['name' => 'Dev', 'visibility' => 'public']);

        $this->store(['name' => 'dev'])
            ->assertSessionHasErrors(['name' => 'このチャンネル名は使えません']);

        $this->assertDatabaseCount('channels', 1);
    }

    public function test_見えないプライベートと同じ名前は_大文字小文字違いも含めてエラーなしで通る(): void
    {
        Channel::createWithCreator($this->other, ['name' => 'Secret', 'visibility' => 'private']);
        Channel::createWithCreator($this->other, ['name' => '秘密', 'visibility' => 'private']);

        $this->store(['name' => 'secret'])->assertSessionHasNoErrors();
        $this->store(['name' => '秘密', 'visibility' => 'private'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('channels', 4);
    }

    // 検査と保存の間に同じ名前が入った場合を、保存の直前に差し込んで再現する。
    public function test_ほぼ同時に同じ名前の公開チャンネルができると_500ではなく入力エラーになる(): void
    {
        Channel::creating(function () {
            DB::table('channels')->insert([
                'name' => '受け入れ確認',
                'visibility' => 'public',
                'created_by' => $this->other->id,
            ]);
        });

        $this->store()
            ->assertRedirect(route('channels.create'))
            ->assertSessionHasErrors(['name' => 'このチャンネル名は使えません']);

        // 差し込んだ行も同じトランザクションなので、一緒に取り消される
        $this->assertDatabaseCount('channels', 0);
        $this->assertDatabaseCount('channel_user', 0);
    }
}
