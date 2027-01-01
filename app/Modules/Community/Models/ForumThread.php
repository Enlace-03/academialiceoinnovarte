<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use App\Models\User;
use App\Modules\Community\Support\ClosingState;
use App\Modules\Community\Support\ForumKinds;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Project;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Database\Eloquent\Builder;
use Database\Factories\ForumThreadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * phase_id es nullable a propósito: un hilo puede ser general del proyecto
 * (sin fase) o específico de una fase — decisión ya confirmada, no un dato
 * incompleto.
 *
 * kind: "proyecto" (cuelga de un proyecto, la audiencia es la suya), "abierto"
 * (sin proyecto, audiencia por ciclo o grado) o "mesa". Sin cycle_id ni
 * school_grade_id, un hilo sin proyecto es para todos.
 */
#[Fillable([
    'project_id', 'phase_id', 'created_by', 'title', 'is_hidden', 'hidden_at', 'hidden_by_user_id',
    'kind', 'category', 'description', 'cycle_id', 'school_grade_id', 'closes_on', 'closed_at',
])]
class ForumThread extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /** El mismo valor por defecto de la columna, para que exista antes de releer. */
    protected $attributes = ['kind' => ForumKinds::PROJECT];

    protected function casts(): array
    {
        return [
            'is_hidden' => 'boolean',
            'hidden_at' => 'datetime',
            'closes_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ForumThreadFactory
    {
        return ForumThreadFactory::new();
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by_user_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(ForumPost::class);
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function schoolGrade(): BelongsTo
    {
        return $this->belongsTo(SchoolGrade::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(CommunityAttachment::class, 'attachable')->orderBy('order');
    }

    /** Misma regla que ForumThreadPolicy::view(); un test compara las dos. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('super_admin') || $user->checkPermissionTo('forums.moderate')) {
            return;
        }

        if ($user->isStaff()) {
            $query->where(function (Builder $any) use ($user): void {
                $any->where('forum_threads.created_by', $user->id);

                if ($user->hasRole('teacher')) {
                    $any->orWhere('kind', ForumKinds::TABLE);
                }

                if ($user->checkPermissionTo('projects.view.all')) {
                    $any->orWhere(fn (Builder $q) => $q->where('kind', ForumKinds::PROJECT)->whereHas('project'));
                } elseif ($user->checkPermissionTo('projects.view.own')) {
                    $any->orWhere(fn (Builder $q) => $q->where('kind', ForumKinds::PROJECT)
                        ->whereHas('project', fn (Builder $p) => $p->where('created_by_user_id', $user->id)));
                }
            });

            return;
        }

        if (! $user->hasRole('student')) {
            $query->whereRaw('1 = 0');

            return;
        }

        $grade = $user->schoolGrade;

        $query->where('forum_threads.is_hidden', false)->where(function (Builder $any) use ($grade): void {
            $any->where(fn (Builder $q) => $q->where('kind', ForumKinds::PROJECT)
                ->whereHas('project', fn (Builder $p) => $p->where('status', 'published')->forGrade($grade)))
                ->orWhere(fn (Builder $q) => $q->whereIn('kind', [ForumKinds::OPEN, ForumKinds::TABLE])
                    ->where(function (Builder $audience) use ($grade): void {
                        $audience->where(fn (Builder $all) => $all->whereNull('forum_threads.cycle_id')->whereNull('forum_threads.school_grade_id'));

                        if ($grade !== null) {
                            $audience->orWhere('forum_threads.school_grade_id', $grade->id)
                                ->orWhere(fn (Builder $c) => $c->whereNull('forum_threads.school_grade_id')->where('forum_threads.cycle_id', $grade->cycle_id));
                        }
                    }));
        });
    }

    /** Sin cerrar: ni a mano ni por fecha. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at')
            ->where(fn (Builder $q) => $q->whereNull('closes_on')->orWhere('closes_on', '>=', SchoolClock::today()->toDateString()));
    }

    public function scopeClosed(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNotNull('closed_at')
            ->orWhere('closes_on', '<', SchoolClock::today()->toDateString()));
    }

    public function isTable(): bool
    {
        return $this->kind === ForumKinds::TABLE;
    }

    public function isClosed(): bool
    {
        return ClosingState::isClosed($this->closes_on, $this->closed_at);
    }

    /** @return array{key: string, label: string} */
    public function closingState(): array
    {
        return ClosingState::describe($this->closes_on, $this->closed_at);
    }
}
