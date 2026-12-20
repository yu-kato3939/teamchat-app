<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsersTableTest extends TestCase
{
    use RefreshDatabase;

    // ---- 既存の動きを壊していない／入れない機能が入っていない ----

    public function test_usersの列は設計書の列だけで_使わない列がない(): void
    {
        $columns = Schema::getColumnListing('users');
        sort($columns);

        // email_verified_at・remember_token・2段階認証の列は使わない（data.md）
        $this->assertSame(['created_at', 'email', 'id', 'name', 'password', 'updated_at'], $columns);
    }

    public function test_表示名の列は30文字まで(): void
    {
        $this->assertSame(30, Schema::getConnection()->selectOne(
            'select character_maximum_length as n from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?',
            ['users', 'name'],
        )->n);
    }

    public function test_メールアドレスの列は大文字小文字を区別しない照合順序である(): void
    {
        // メールアドレスは入力のまま保存するので、登録の重複とログインでの大文字小文字の違いは、
        // この照合順序が吸収している（RegisterTest・LoginTest）。_ci でなくなったら、ここで気づく
        $collation = Schema::getConnection()->selectOne(
            'select collation_name as c from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?',
            ['users', 'email'],
        )->c;

        $this->assertStringEndsWith('_ci', $collation);
    }

    public function test_初期の_ap_i_user_のルートは残っていない(): void
    {
        $this->getJson('/api/user')->assertNotFound();
    }

    public function test_fortify標準のパスワード再確認のルートは作られていない(): void
    {
        $this->get('/user/confirm-password')->assertNotFound();
        $this->get('/user/confirmed-password-status')->assertNotFound();
        $this->post('/user/confirm-password')->assertNotFound();
    }

    public function test_使わない機能のルートは作られていない(): void
    {
        foreach (['/forgot-password', '/reset-password', '/email/verify', '/two-factor-challenge', '/user/password', '/user/profile-information'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
