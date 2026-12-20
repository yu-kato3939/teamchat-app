<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsrfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Laravel は、環境が testing のときだけ CSRF の確認を飛ばす。確かめるために、testing でなくす
        $this->app->detectEnvironment(fn () => 'local');
    }

    public function test_トークンなしの登録は419になりアカウントができない(): void
    {
        $this->post(route('register.store'), [
            'name' => '新井 次郎',
            'email' => 'arai@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(419);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_トークンが違う登録は419になりアカウントができない(): void
    {
        $this->withSession(['_token' => 'session-token'])
            ->post(route('register.store'), [
                '_token' => 'different-token',
                'name' => '新井 次郎',
                'email' => 'arai@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertStatus(419);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_トークンなしのログインは419になりログインしない(): void
    {
        User::factory()->create(['email' => 'sato@example.com']);

        $this->post(route('login.store'), ['email' => 'sato@example.com', 'password' => 'password'])
            ->assertStatus(419);

        $this->assertGuest();
    }

    public function test_トークンなしのログアウトは419になりログイン状態のまま残る(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertStatus(419);

        $this->assertAuthenticatedAs($user);
    }

    public function test_正しいトークンつきの登録は通る(): void
    {
        // 上の419が「トークンがないから」であって、環境の切り替えで別のものが壊れたからではないことを確かめる
        $this->withSession(['_token' => 'session-token'])
            ->post(route('register.store'), [
                '_token' => 'session-token',
                'name' => '新井 次郎',
                'email' => 'arai@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertRedirect(route('channels.index'));

        $this->assertDatabaseCount('users', 1);
    }
}
