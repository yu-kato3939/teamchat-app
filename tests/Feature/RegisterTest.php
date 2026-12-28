<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    // ---- 画面 ----

    public function test_登録画面に表示名とメールアドレスとパスワードと確認用の欄が出る(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('新規登録')
            ->assertSee('チームチャットアプリ')
            ->assertSee('表示名')
            ->assertSee('メールアドレス')
            ->assertSee('パスワード（確認用）')
            ->assertSee('登録する')
            // ※ で始まる注記はモックの見本のためのもので、画面には出さない
            ->assertDontSee('※');
    }

    // ---- 登録できる ----

    public function test_登録するとログイン済みになりチャンネル一覧へ移る(): void
    {
        $this->register()->assertRedirect(route('channels.index'));

        $user = User::firstWhere('email', 'arai@example.com');
        $this->assertSame('新井 次郎', $user->name);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_登録したあとのチャンネル一覧の上部バーに入力した表示名が出る(): void
    {
        $this->followingRedirects()->register()
            ->assertOk()
            ->assertSee('新井 次郎')
            ->assertSee('ログアウト');
    }

    public function test_パスワードは平文ではなくハッシュで保存される(): void
    {
        $this->register(['password' => 'password123', 'password_confirmation' => 'password123']);

        $stored = User::firstWhere('email', 'arai@example.com')->password;
        $this->assertNotSame('password123', $stored);
        $this->assertTrue(Hash::check('password123', $stored));
    }

    public function test_登録前に開こうとしていた画面ではなくチャンネル一覧へ移る(): void
    {
        // Fortify の標準は開こうとしていた画面へ戻す。設計書は戻さない（Q-42）
        $this->withSession(['url.intended' => url('/somewhere-else')])
            ->register()
            ->assertRedirect(route('channels.index'));
    }

    public function test_同じ表示名の人がいても登録できる(): void
    {
        User::factory()->create(['name' => '新井 次郎']);

        $this->register()->assertRedirect(route('channels.index'));

        $this->assertDatabaseCount('users', 2);
    }

    public function test_メールアドレスは入力したとおりに保存される(): void
    {
        // 設計書に小文字にそろえる決めはない。Fortify の標準（小文字化）には任せず、入力のまま残す
        $this->register(['email' => 'Arai@Example.COM'])->assertRedirect(route('channels.index'));

        $this->assertDatabaseHas('users', ['email' => 'Arai@Example.COM']);
    }

    public function test_メールアドレスや表示名が文字列でなく配列で送られても_500にならず入力エラーになる(): void
    {
        // Fortify の標準の小文字化は配列を受けると例外になる。標準を外してあるので、ここで確かめる
        $this->register(['email' => ['arai@example.com']])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);

        $this->register(['name' => ['新井 次郎']])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['name' => '表示名を入力してください']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_送られてきたidでは登録されず_idは採番される(): void
    {
        $this->register(['id' => 9999])->assertRedirect(route('channels.index'));

        $this->assertDatabaseMissing('users', ['id' => 9999]);
        $this->assertDatabaseCount('users', 1);
    }

    // ---- 必須 ----

    public function test_表示名が空だとエラーになり保存されない(): void
    {
        $this->assertRejected(['name' => ''], 'name', '表示名を入力してください');
    }

    public function test_表示名が空白と改行だけだと空として扱われる(): void
    {
        $this->assertRejected(['name' => " \n　 "], 'name', '表示名を入力してください');
    }

    public function test_メールアドレスが空だとエラーになり保存されない(): void
    {
        $this->assertRejected(['email' => ''], 'email', 'メールアドレスを入力してください');
    }

    public function test_パスワードが空だとエラーになり保存されない(): void
    {
        $this->assertRejected(['password' => '', 'password_confirmation' => ''], 'password', 'パスワードを入力してください');
    }

    public function test_確認用が空だとエラーになり保存されない(): void
    {
        $this->assertRejected(['password_confirmation' => ''], 'password_confirmation', 'パスワード（確認用）を入力してください');
    }

    // ---- 形式・一致・重複 ----

    public function test_形式の違うメールアドレスはエラーになり保存されない(): void
    {
        $this->assertRejected(['email' => 'not-an-email'], 'email', 'メールアドレスの形式で入力してください');
    }

    public function test_確認用がパスワードと違うと確認用の欄にエラーが出て保存されない(): void
    {
        $this->assertRejected(
            ['password' => 'password123', 'password_confirmation' => 'password124'],
            'password_confirmation',
            'パスワード（確認用）が一致しません',
        );
    }

    public function test_登録済みのメールアドレスだとエラーになりアカウントが増えない(): void
    {
        User::factory()->create(['email' => 'arai@example.com']);

        $this->register()
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => 'このメールアドレスはすでに登録されています']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_大文字小文字だけ違うメールアドレスも登録済みとして扱われる(): void
    {
        User::factory()->create(['email' => 'arai@example.com']);

        $this->assertRejected(['email' => 'ARAI@example.com'], 'email', 'このメールアドレスはすでに登録されています', users: 1);
    }

    public function test_検証のあとで同じメールアドレスが先に登録されても_500にならず入力エラーになる(): void
    {
        // ほぼ同時に登録された場合の再現。保存の直前に同じメールアドレスの行が入り、UNIQUE に当たる
        User::creating(function () {
            DB::table('users')->insert([
                'name' => '先に登録した人',
                'email' => 'arai@example.com',
                'password' => 'x',
            ]);
        });

        $this->register()
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => 'このメールアドレスはすでに登録されています']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    // ---- 境界 ----

    public function test_表示名は30文字で登録できる(): void
    {
        $this->register(['name' => str_repeat('あ', 30)])->assertRedirect(route('channels.index'));

        $this->assertDatabaseHas('users', ['name' => str_repeat('あ', 30)]);
    }

    public function test_表示名が31文字だとエラーになり保存されない(): void
    {
        $this->assertRejected(['name' => str_repeat('あ', 31)], 'name', '表示名は30文字以内で入力してください');
    }

    public function test_メールアドレスは254文字で登録できる(): void
    {
        // 254 文字を超える宛先はメールアドレスの形式として成り立たない（RFC 5321）。
        // email:filter も標準の email も形式違反にするので、通る最長の長さで確かめる
        $email = $this->emailOfLength(254);

        $this->register(['email' => $email])->assertRedirect(route('channels.index'));

        $this->assertDatabaseHas('users', ['email' => $email]);
    }

    public function test_メールアドレスが255文字だと長さのエラーになり保存されない(): void
    {
        // 255 文字は形式の違反ではなく、長さの違反として出す
        $this->assertRejected(
            ['email' => $this->emailOfLength(255)],
            'email',
            'メールアドレスは254文字以内で入力してください',
        );
    }

    public function test_パスワードは8文字で登録できる(): void
    {
        $this->register(['password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertRedirect(route('channels.index'));

        $this->assertDatabaseCount('users', 1);
    }

    public function test_パスワードが7文字だとエラーになり保存されない(): void
    {
        $this->assertRejected(
            ['password' => '1234567', 'password_confirmation' => '1234567'],
            'password',
            'パスワードは8文字以上で入力してください',
        );
    }

    // ---- エラーのときの画面 ----

    public function test_入力エラーで戻った画面にエラー文が出る(): void
    {
        $this->followingRedirects()
            ->register(['password' => '1234567', 'password_confirmation' => '1234567'])
            ->assertOk()
            ->assertSee('パスワードは8文字以上で入力してください')
            ->assertSee('登録する');
    }

    public function test_入力エラーで戻ると表示名とメールアドレスは残りパスワードは残らない(): void
    {
        $this->register(['name' => '残る名前', 'password' => '1234567', 'password_confirmation' => '1234567'])
            ->assertSessionHasInput('name', '残る名前')
            ->assertSessionHasInput('email', 'arai@example.com')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
    }

    public function test_入力エラーで戻った画面の表示名の文字数表示は入力した文字数になる(): void
    {
        $this->followingRedirects()
            ->register(['name' => 'あいうえお', 'email' => ''])
            ->assertSee('5 / 30');
    }

    // ---- 想定外の送り方（500 にしない） ----

    public function test_配列で送られた欄があっても_エラーで戻った画面を開ける(): void
    {
        $messages = [
            'name' => '表示名を入力してください',
            'email' => 'メールアドレスを入力してください',
            'password' => 'パスワードを入力してください',
            'password_confirmation' => 'パスワード（確認用）を入力してください',
        ];

        foreach ($messages as $field => $message) {
            $this->register([$field => ['x']])
                ->assertRedirect(route('register'))
                ->assertSessionHasErrors([$field => $message]);

            // 戻った先の画面で、古い入力を描くときに落ちないこと
            $this->get(route('register'))->assertOk();

            $this->assertDatabaseCount('users', 0);
            $this->assertGuest();
        }
    }

    public function test_rememberを付けて送っても500にならず登録されてログイン済みになる(): void
    {
        // ログインの保持は作らない。users に remember_token の列はなく、付けて送られても無視する
        foreach (['1', 'on', 'true'] as $remember) {
            $this->register(['remember' => $remember, 'email' => "arai-{$remember}@example.com"])
                ->assertRedirect(route('channels.index'));

            $this->assertAuthenticated();
            $this->post(route('logout'));
        }

        $this->assertDatabaseCount('users', 3);
    }

    public function test_rememberを付けて送ってもログイン状態を保持する印は作られない(): void
    {
        $response = $this->register(['remember' => '1'])->assertRedirect(route('channels.index'));

        $response->assertCookieMissing($this->app['auth']->guard()->getRecallerName());
    }

    // ---- ヘルパー ----

    private function register(array $overrides = []): TestResponse
    {
        return $this->from(route('register'))->post(route('register.store'), array_merge([
            'name' => '新井 次郎',
            'email' => 'arai@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides));
    }

    /**
     * 登録できず、登録画面へ戻り、欄の下に文が出て、アカウントが増えず、ログインもしていないこと。
     */
    private function assertRejected(array $overrides, string $field, string $message, int $users = 0): void
    {
        $this->register($overrides)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('users', $users);
        $this->assertGuest();
    }

    /**
     * 形式として正しい、指定した長さのメールアドレス（ローカル部 64 文字、各ラベル 63 文字まで）。
     */
    private function emailOfLength(int $length): string
    {
        $domainLength = $length - 64 - 1;
        $labels = [];
        while ($domainLength > 63) {
            $labels[] = str_repeat('b', 63);
            $domainLength -= 64;
        }
        $labels[] = str_repeat('c', $domainLength);

        $email = str_repeat('a', 64).'@'.implode('.', $labels);
        $this->assertSame($length, strlen($email));

        return $email;
    }
}
