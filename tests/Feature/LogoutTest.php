<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_ログアウトするとログイン画面へ移りログイン状態でなくなる(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('channels.index'))
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_ログアウトしたあとはチャンネル一覧を開けずログイン画面へ移る(): void
    {
        $user = User::factory()->create(['email' => 'sato@example.com']);
        $this->post(route('login.store'), ['email' => 'sato@example.com', 'password' => 'password']);
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));
        $this->get(route('channels.index'))->assertRedirect(route('login'));
    }

    public function test_ログアウトしてもアカウントは消えない(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
    }

    public function test_ログインしていない人のログアウトはログイン画面へ移る(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
