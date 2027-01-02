<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Channel extends Model
{
    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    /**
     * 作成者（created_by）は入力から受けないので、ここに入れない。
     *
     * @var array<int, string>
     */
    protected $fillable = ['name', 'description', 'visibility'];

    /**
     * @var array<string, string>
     */
    protected $casts = ['created_by' => 'integer'];

    /**
     * チャンネルを作り、作成者をメンバーにする（公開・プライベートとも。1つのトランザクション）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function createWithCreator(User $creator, array $attributes): self
    {
        return DB::transaction(function () use ($creator, $attributes) {
            $channel = $creator->createdChannels()->create($attributes);
            $channel->members()->attach($creator->id, ['created_at' => $channel->created_at]);

            return $channel;
        });
    }

    /**
     * 見られるチャンネル（公開である、または自分の行がある）。複数件を取るときの取得条件に使う。
     * 後ろに条件を足しても崩れないように、全体を括弧でまとめる。
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $query) use ($user) {
            $query->where('visibility', self::VISIBILITY_PUBLIC)
                ->orWhereHas('members', fn (Builder $members) => $members->whereKey($user->id));
        });
    }

    /**
     * 作成が古い順（Q-09）。同じ時刻でも順序が決まるように id を足す。
     */
    public function scopeOldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    public function isPublic(): bool
    {
        return $this->visibility === self::VISIBILITY_PUBLIC;
    }

    public function isCreatedBy(User $user): bool
    {
        return $this->created_by === $user->id;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('created_at');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
