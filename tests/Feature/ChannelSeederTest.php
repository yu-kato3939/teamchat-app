<?php

namespace Tests\Feature;

use App\Models\Channel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChannelSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_初期データで4つのチャンネルが名前_公開範囲_作成者_説明つきで入る(): void
    {
        $this->seed(DatabaseSeeder::class);

        $actual = Channel::oldestFirst()->with('creator')->get()
            ->map(fn (Channel $c) => [$c->name, $c->visibility, $c->creator->email, $c->description])
            ->all();

        $this->assertSame([
            ['全体連絡', 'public', 'suzuki@example.com', '全員に共有したいこと'],
            ['開発', 'public', 'sato@example.com', '開発に関する相談と報告'],
            ['雑談', 'public', 'takahashi@example.com', 'なんでもどうぞ'],
            ['採用プロジェクト', 'private', 'sato@example.com', '採用まわりの進行'],
        ], $actual);
    }

    public function test_メンバーの行は5行で_採用プロジェクトは佐藤と鈴木(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('channel_user', 5);
        $this->assertEqualsCanonicalizing(
            ['sato@example.com', 'suzuki@example.com'],
            Channel::where('name', '採用プロジェクト')->firstOrFail()->members->pluck('email')->all(),
        );
    }
}
