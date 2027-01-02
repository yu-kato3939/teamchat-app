<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * メッセージと返信（parent_id があれば返信）。画面と投稿は実装単位4・5。
 * 削除済みを含めるか除くかは取得のたびに書くので、SoftDeletes は使わない（data.md）。
 */
class Message extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = ['channel_id', 'user_id', 'parent_id', 'body', 'edited_at', 'deleted_at'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'edited_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}
