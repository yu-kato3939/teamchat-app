<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // ファクトリのパスワードは「password」
        $this->user = User::factory()->create(['name' => '佐藤 太郎', 'email' => 'sato@example.com']);
    }

    // ---- 画面 ----

    public function test_ログイン画面にメールアドレスとパスワードの欄と新規登録への入口が出る(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ログイン')
            ->assertSee('チームチャットアプリ')
            ->assertSee('メールアドレス')
            ->assertSee('パスワード')
            ->assertSee('新規登録')
            // ※ で始まる注記はモックの見本のためのもので、画面には出さない
            ->assertDontSee('※');
    }

    // ---- ログインできる ----

    public function test_ログインするとチャンネル一覧へ移る(): void
    {
        $this->login()->assertRedirect(route('channels.index'));

        $this->assertAuthenticatedAs($this->user);
    }

    public function test_ログインしたあとのチャンネル一覧の上部バーにログイン中の表示名が出る(): void
    {
        $this->followingRedirects()->login()
            ->assertOk()
            ->assertSee('佐藤 太郎')
            ->assertSee('ログアウト');
    }

    public function test_ログイン前に開こうとしていた画面ではなくチャンネル一覧へ移る(): void
    {
        // Fortify の標準は開こうとしていた画面へ戻す。設計書は戻さない（Q-42）
        $this->withSession(['url.intended' => url('/somewhere-else')])
            ->login()
            ->assertRedirect(route('channels.index'));
    }

    public function test_ログインするとセッションの識別子が入れ替わる(): void
    {
        $this->startSession();
        $before = session()->getId();

        $this->login();

        // ログイン前に発行された識別子を使い続けさせない（セッション固定の対策）
        $this->assertNotSame($before, session()->getId());
    }

    public function test_メールアドレスの前後の空白は取り除かれてログインできる(): void
    {
        $this->login(['email' => " sato@example.com\n"])->assertRedirect(route('channels.index'));

        $this->assertAuthenticatedAs($this->user);
    }

    public function test_大文字小文字が違うメールアドレスでもログインできる(): void
    {
        // 保存のときに小文字へそろえていないので、照合は DB の照合順序（大文字小文字を区別しない）に任せる
        $this->login(['email' => 'SATO@Example.com'])->assertRedirect(route('channels.index'));

        $this->assertAuthenticatedAs($this->user);
    }

    public function test_ログイン状態を保つ指定が送られても_500にならず通常どおりログインする(): void
    {
        // 「ログイン状態を保つ」は作らない（data.md「users」）。users に remember_token の列がないので、指定を受けると例外になる
        $response = $this->login(['remember' => '1']);

        $response->assertRedirect(route('channels.index'));
        $this->assertAuthenticatedAs($this->user);
        // 記憶用の Cookie を発行しない
        $this->assertNull(collect($response->headers->getCookies())->first(
            fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'),
        ));
    }

    public function test_メールアドレスが配列で送られても_500にならず入力エラーになる(): void
    {
        $this->login(['email' => ['sato@example.com']])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);

        $this->assertGuest();
    }

    public function test_ログイン状態を保つ指定がクエリに付いていても_記憶用の印は作られない(): void
    {
        // フォームの値だけでなく、宛先の末尾（?remember=1）も無視する
        $response = $this->from(route('login'))->post(
            route('login.store', ['remember' => 1]),
            ['email' => 'sato@example.com', 'password' => 'password'],
        );

        $response->assertRedirect(route('channels.index'));
        $this->assertAuthenticatedAs($this->user);
        $response->assertCookieMissing($this->app['auth']->guard()->getRecallerName());
    }

    public function test_大文字を混ぜて登録したメールアドレスは_小文字でも大文字でもログインできる(): void
    {
        // 保存は入力のまま。大文字小文字の違いは DB の照合順序が吸収する
        $this->post(route('register.store'), [
            'name' => '新井 次郎',
            'email' => 'Arai@Example.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $this->post(route('logout'));
        $this->assertGuest();

        foreach (['arai@example.com', 'ARAI@EXAMPLE.COM', 'Arai@Example.COM'] as $email) {
            $this->login(['email' => $email, 'password' => 'password123'])
                ->assertRedirect(route('channels.index'));

            $this->assertAuthenticated();
            $this->post(route('logout'));
        }
    }

    // ---- 失敗 ----

    public function test_配列で送られた欄があっても_エラーで戻った画面を開ける(): void
    {
        $messages = [
            'email' => 'メールアドレスを入力してください',
            'password' => 'パスワードを入力してください',
        ];

        foreach ($messages as $field => $message) {
            $this->login([$field => ['x']])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors([$field => $message]);

            // 戻った先の画面で、古い入力を描くときに落ちないこと
            $this->get(route('login'))->assertOk();

            $this->assertGuest();
        }
    }

    public function test_パスワードが違うとログイン画面へ戻り_パスワード欄にエラーが出る(): void
    {
        $this->login(['password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['password' => 'メールアドレスまたはパスワードが正しくありません'])
            ->assertSessionDoesntHaveErrors('email');

        $this->assertGuest();
    }

    public function test_登録されていないメールアドレスでも同じ文が出る(): void
    {
        // どちらが違うのかを、返事から読み取れないようにする
        $this->login(['email' => 'nobody@example.com'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['password' => 'メールアドレスまたはパスワードが正しくありません'])
            ->assertSessionDoesntHaveErrors('email');

        $this->assertGuest();
    }

    public function test_失敗して戻った画面にエラー文が出る(): void
    {
        $this->followingRedirects()->login(['password' => 'wrong-password'])
            ->assertOk()
            ->assertSee('メールアドレスまたはパスワードが正しくありません');
    }

    public function test_失敗して戻るとメールアドレスは残りパスワードは残らない(): void
    {
        $this->login(['password' => 'wrong-password'])
            ->assertSessionHasInput('email', 'sato@example.com')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_何度失敗しても回数制限にならず_そのあと正しく入力すればログインできる(): void
    {
        foreach (range(1, 10) as $_) {
            $this->login(['password' => 'wrong-password'])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['password' => 'メールアドレスまたはパスワードが正しくありません']);
        }

        $this->login()->assertRedirect(route('channels.index'));
        $this->assertAuthenticatedAs($this->user);
    }

    // ---- 必須 ----

    public function test_メールアドレスが空だとエラーになりログインしない(): void
    {
        $this->login(['email' => ''])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);

        $this->assertGuest();
    }

    public function test_メールアドレスが空白と改行だけだと空として扱われる(): void
    {
        $this->login(['email' => " \n "])
            ->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);

        $this->assertGuest();
    }

    public function test_パスワードが空だとエラーになりログインしない(): void
    {
        $this->login(['password' => ''])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['password' => 'パスワードを入力してください']);

        $this->assertGuest();
    }

    // ---- ヘルパー ----

    private function login(array $overrides = []): TestResponse
    {
        return $this->from(route('login'))->post(route('login.store'), array_merge([
            'email' => 'sato@example.com',
            'password' => 'password',
        ], $overrides));
    }
}
