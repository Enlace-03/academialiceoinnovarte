<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Conversación entre dos personas. Quién puede hablar con quién: ContactDirectory. */
#[Fillable(['user_one_id', 'user_two_id', 'last_message_at'])]
class DirectConversation extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DirectMessage::class);
    }

    /** El último mensaje visible, para la lista. */
    public function lastMessage(): HasOne
    {
        return $this->hasOne(DirectMessage::class)->ofMany(['id' => 'max'], fn (Builder $q) => $q->where('is_hidden', false));
    }

    public function scopeOf(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id));
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [$this->user_one_id, $this->user_two_id], true);
    }

    public function other(User $user): User
    {
        return $this->user_one_id === $user->id ? $this->userTwo : $this->userOne;
    }

    public function involvesStudent(): bool
    {
        return $this->userOne->hasRole('student') || $this->userTwo->hasRole('student');
    }
}
