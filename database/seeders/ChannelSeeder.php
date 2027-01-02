<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 初期データのチャンネルとメンバー（F-22、spec 5-4）。アカウントは DatabaseSeeder が先に作る。
 * 説明は mockup/channels.html の文。
 */
class ChannelSeeder extends Seeder
{
    public function run(): void
    {
        $this->channel('suzuki@example.com', '全体連絡', '全員に共有したいこと');
        $this->channel('sato@example.com', '開発', '開発に関する相談と報告');
        $this->channel('takahashi@example.com', '雑談', 'なんでもどうぞ');

        // 作成者の行が先にできる（メンバー一覧は、作成者が先頭で追加した順。Q-38）
        $recruit = $this->channel('sato@example.com', '採用プロジェクト', '採用まわりの進行', Channel::VISIBILITY_PRIVATE);
        $recruit->members()->attach($this->user('suzuki@example.com')->id, ['created_at' => now()]);
    }

    private function channel(
        string $creatorEmail,
        string $name,
        string $description,
        string $visibility = Channel::VISIBILITY_PUBLIC,
    ): Channel {
        return Channel::createWithCreator($this->user($creatorEmail), compact('name', 'description', 'visibility'));
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }
}
