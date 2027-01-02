<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use App\Models\User;
use App\Modules\Community\Support\ClosingState;
use App\Modules\Community\Support\StaffPostAudience;
use App\Modules\Community\Support\StaffPostTypes;
use App\Modules\Shared\Support\SchoolClock;
use Database\Factories\StaffPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Publicación, aviso o reunión de directivos para los docentes. */
#[Fillable([
    'type', 'audience', 'title', 'message', 'meeting_date', 'meeting_time', 'place', 'meeting_url',
    'closes_on', 'closed_at', 'cancelled_at', 'school_event_id', 'created_by_user_id',
])]
class StaffPost extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'closes_on' => 'date',
            'closed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function newFactory(): StaffPostFactory
    {
        return StaffPostFactory::new();
    }

    public function scopeClosed(Builder $query): void
    {
        $query->where(fn (Builder $any) => $any->whereNotNull('closed_at')->orWhereNotNull('cancelled_at')
            ->orWhereDate('closes_on', '<', SchoolClock::today()->toDateString()));
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at')->whereNull('cancelled_at')->whereDate('closes_on', '>=', SchoolClock::today()->toDateString());
    }

    /** Primero las abiertas, por la que cierra antes; luego las cerradas, de la más reciente. */
    public function scopeOpenFirst(Builder $query): void
    {
        $today = SchoolClock::today()->toDateString();
        $closed = 'closed_at is not null or cancelled_at is not null or closes_on < ?';

        $query->orderByRaw("({$closed})", [$today])
            ->orderByRaw("case when ({$closed}) then null else closes_on end", [$today])
            ->orderByDesc('id');
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function schoolEvent(): BelongsTo
    {
        return $this->belongsTo(SchoolEvent::class)->withTrashed();
    }

    public function targets(): HasMany
    {
        return $this->hasMany(StaffPostTarget::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        StaffPostAudience::scope($query, $user);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(StaffPostReply::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(StaffPostReceipt::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(CommunityAttachment::class, 'attachable')->orderBy('order');
    }

    public function isMeeting(): bool
    {
        return StaffPostTypes::isMeeting($this->type);
    }

    public function isClosed(): bool
    {
        return ClosingState::isClosed($this->closes_on, $this->closed_at, $this->cancelled_at);
    }

    /** @return array{key: string, label: string} */
    public function closingState(): array
    {
        return ClosingState::describe($this->closes_on, $this->closed_at, $this->cancelled_at);
    }
}
