<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use App\Models\User;
use Database\Factories\StaffPostReplyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Respuestas de un solo nivel, como en el foro. */
#[Fillable(['staff_post_id', 'parent_reply_id', 'user_id', 'content', 'is_hidden', 'hidden_at', 'hidden_by_user_id'])]
class StaffPostReply extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'hidden_at' => 'datetime'];
    }

    protected static function newFactory(): StaffPostReplyFactory
    {
        return StaffPostReplyFactory::new();
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(StaffPost::class, 'staff_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_reply_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(CommunityAttachment::class, 'attachable')->orderBy('order');
    }
}
