<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Models;

use App\Models\User;
use App\Modules\Assessment\Support\AgendaNoteTypes;
use App\Modules\Community\Models\CommunityAttachment;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Project;
use Database\Factories\ObservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'student_id', 'teacher_id', 'project_id', 'content', 'visible_to_parents',
    'type', 'recommendations', 'school_grade_id', 'shared_at', 'confirm_reminded_at',
])]
class Observation extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $casts = [
        'visible_to_parents' => 'boolean',
        'shared_at' => 'datetime',
        'confirm_reminded_at' => 'datetime',
    ];

    protected static function newFactory(): ObservationFactory
    {
        return ObservationFactory::new();
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function schoolGrade(): BelongsTo
    {
        return $this->belongsTo(SchoolGrade::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(ObservationRead::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(CommunityAttachment::class, 'attachable')->orderBy('order');
    }

    /** Notas de la agenda, ya enviadas. Las de /academia son internas y quedan fuera. */
    public function scopeShared(Builder $query): void
    {
        $query->whereNotNull('observations.shared_at');
    }

    public function isShared(): bool
    {
        return $this->shared_at !== null;
    }

    public function isCall(): bool
    {
        return $this->type === AgendaNoteTypes::CALL;
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
