<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRedirectTest extends TestCase
{
    use RefreshDatabase;

    // ---- 未ログイン ----

    public function test_ログインしていない人がチャンネル一覧を開くとログイン画面へ移る(): void
    {
        $this->get(route('channels.index'))->assertRedirect(route('login'));
    }

    public function test_ログインしていない人がルートを開くとログイン画面へ移る(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    // ---- ログイン済み ----

    public function test_ログイン済みの人がルートを開くとチャンネル一覧へ移る(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('channels.index'));
    }

    public function test_ログイン済みの人がログイン画面を開くとチャンネル一覧へ移る(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('channels.index'));
    }

    public function test_ログイン済みの人が新規登録の画面を開くとチャンネル一覧へ移る(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect(route('channels.index'));
    }

    public function test_ログイン済みの人がログインを送信してもチャンネル一覧へ移る(): void
    {
        $user = User::factory()->create(['email' => 'sato@example.com']);

        $this->actingAs($user)
            ->post(route('login.store'), ['email' => 'sato@example.com', 'password' => 'wrong'])
            ->assertRedirect(route('channels.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_ログイン済みの人が登録を送信してもアカウントは増えずチャンネル一覧へ移る(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('register.store'), [
            'name' => '新井 次郎',
            'email' => 'arai@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('channels.index'));

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseMissing('users', ['email' => 'arai@example.com']);
    }

    // ---- セッション切れ ----

    public function test_セッションが切れたあとに画面を開くとログイン画面へ移る(): void
    {
        $user = User::factory()->create(['email' => 'sato@example.com']);
        $this->post(route('login.store'), ['email' => 'sato@example.com', 'password' => 'password']);
        $this->get(route('channels.index'))->assertOk();

        // セッションの有効期限が切れた状態。ガードが覚えているユーザーも忘れさせ、次のリクエストとして扱う
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->get(route('channels.index'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
