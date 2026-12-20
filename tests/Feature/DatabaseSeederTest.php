<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_初期データで3つのアカウントが入る(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseHas('users', ['name' => '佐藤 太郎', 'email' => 'sato@example.com']);
        $this->assertDatabaseHas('users', ['name' => '鈴木 花子', 'email' => 'suzuki@example.com']);
        $this->assertDatabaseHas('users', ['name' => '高橋 健', 'email' => 'takahashi@example.com']);
    }

    public function test_初期データのパスワードは平文ではなくハッシュで保存される(): void
    {
        $this->seed(DatabaseSeeder::class);

        $stored = User::firstWhere('email', 'sato@example.com')->password;
        $this->assertNotSame('password', $stored);
        $this->assertTrue(Hash::check('password', $stored));
    }

    public function test_初期データの3人とも_メールアドレスとパスワードでログインできる(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['sato@example.com', 'suzuki@example.com', 'takahashi@example.com'] as $email) {
            $this->post(route('login.store'), ['email' => $email, 'password' => 'password'])
                ->assertRedirect(route('channels.index'));
            $this->assertAuthenticatedAs(User::firstWhere('email', $email));

            // 次の人でログインし直すため、いったんログアウトする
            $this->post(route('logout'));
            $this->assertGuest();
        }
    }
}
