<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 定義は docs/design/data.md「messages（メッセージと返信）」。
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('parent_id')->nullable()->index()->constrained('messages')->cascadeOnDelete();
            $table->string('body', 1000);
            $table->timestamp('edited_at')->nullable();
            // 削除は行を消さずに日時を入れる。SoftDeletes は使わない。
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            $table->index(['channel_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
