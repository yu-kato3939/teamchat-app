<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * 初期データ（F-22）。いまはアカウント3つとチャンネル4つ。
     * メッセージは、実装単位4でここに足す。
     * メールアドレスの UNIQUE があるので、入れ直すときは migrate:fresh --seed。
     */
    public function run(): void
    {
        $accounts = [
            ['name' => '佐藤 太郎', 'email' => 'sato@example.com'],
            ['name' => '鈴木 花子', 'email' => 'suzuki@example.com'],
            ['name' => '高橋 健', 'email' => 'takahashi@example.com'],
        ];

        foreach ($accounts as $account) {
            User::create($account + ['password' => 'password']);
        }

        $this->call(ChannelSeeder::class);
    }
}
