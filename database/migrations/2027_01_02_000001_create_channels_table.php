<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 定義は docs/design/data.md「channels（チャンネル）」。
     */
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            // name には UNIQUE を付けない。見えないプライベートとの同名を弾くと、存在が漏れる。
            $table->string('name', 50);
            // 公開どうしの同名だけを、最後に DB で止めるための生成列。
            $table->string('public_name', 50)
                ->nullable()
                ->virtualAs("case when visibility = 'public' then name end")
                ->unique();
            $table->string('description', 200)->nullable();
            $table->string('visibility', 10);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
