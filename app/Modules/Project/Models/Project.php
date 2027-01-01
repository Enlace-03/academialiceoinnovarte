<?php

declare(strict_types=1);

namespace App\Modules\Project\Models;

use App\Models\User;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Models\PrivateChatThread;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Tracking\Models\StudentProgress;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Shared\Support\SchoolClock;

#[Fillable([
    'cycle_id', 'created_by_user_id', 'title', 'status', 'problem_situation',
    'guiding_question', 'purpose', 'semester', 'year',
    'suggested_duration_weeks', 'expected_impact', 'type', 'structure', 'school_grade_id',
    'starts_on', 'closes_on', 'rubric_id', 'guide_item_id', 'cover_disk', 'cover_path',
])]
class Project extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * draft: recién creado, no visible para estudiantes (ProjectPolicy).
     * published: visible para estudiantes del ciclo correspondiente.
     */
    public const STATUSES = [
        'draft' => 'Borrador',
        'published' => 'Publicado',
    ];

    // En memoria también: el observer lee 'structure' al crear.
    protected $attributes = ['type' => 'abp', 'structure' => 'fases'];

    protected $casts = [
        'starts_on' => 'date',
        'closes_on' => 'date',
    ];

    /** Sin grado asignado no se ve nada; sin grado en el proyecto, lo ve todo el ciclo. */
    public function scopeForGrade(Builder $query, ?SchoolGrade $grade): void
    {
        if ($grade === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where($query->qualifyColumn('cycle_id'), $grade->cycle_id)
            ->where(fn (Builder $q) => $q
                ->whereNull($q->qualifyColumn('school_grade_id'))
                ->orWhere($q->qualifyColumn('school_grade_id'), $grade->id));
    }

    /** Los proyectos que la persona puede editar (y evaluar): todos con .all, si no los suyos. */
    public function scopeEditableBy(Builder $query, User $user): void
    {
        if ($user->hasPermissionTo('projects.update.all')) {
            return;
        }

        $query->where($query->qualifyColumn('created_by_user_id'), $user->hasPermissionTo('projects.update.own') ? $user->id : 0);
    }

    /**
     * ¿Se puede editar en el formulario del portal sin perder datos? Si no, se
     * edita en /academia.
     */
    public function fitsSimpleForm(): bool
    {
        $phases = $this->phases()->with('expectedEvidences')->get();
        $evidences = $phases->flatMap->expectedEvidences;

        $simple = $evidences->count() >= 1 && $evidences->count() <= 10
            && $this->rubric_id !== null
            && $evidences->every(fn ($e) => $e->due_date !== null && $e->rubric_id === $this->rubric_id
                && $e->alternative_group === null && $e->type !== 'participacion_foro')
            && $this->thinkingFields()->count() <= 1;

        if (! $simple) {
            return false;
        }

        return $this->structure === 'libre'
            ? $phases->every(fn ($phase) => $phase->expectedEvidences->count() === 1)
            : $phases->pluck('order')->sort()->values()->all() === array_keys(Phase::INSTITUTIONAL_NAMES);
    }

    public function isClosed(): bool
    {
        return $this->closes_on !== null && $this->closes_on->toDateString() < SchoolClock::today()->toDateString();
    }

    public function schoolGrade(): BelongsTo
    {
        return $this->belongsTo(SchoolGrade::class);
    }

    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class)->withTrashed();
    }

    public function guideItem(): BelongsTo
    {
        return $this->belongsTo(LibraryItem::class, 'guide_item_id');
    }

    /** Materiales del proyecto entero (los de una fase están en Phase::resources). */
    public function materials(): HasMany
    {
        return $this->hasMany(Resource::class)->whereNull('phase_id')->orderBy('id');
    }

    protected static function newFactory(): ProjectFactory
    {
        return ProjectFactory::new();
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function thinkingFields(): BelongsToMany
    {
        return $this->belongsToMany(ThinkingField::class, 'project_thinking_field');
    }

    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class)->orderBy('order');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(ProjectTeam::class);
    }

    public function forumThreads(): HasMany
    {
        return $this->hasMany(ForumThread::class);
    }

    public function privateChatThreads(): HasMany
    {
        return $this->hasMany(PrivateChatThread::class);
    }

    /**
     * Vista plana de participación entre todos los hilos del proyecto —
     * mismo patrón que expectedEvidences() (hasManyThrough soporta un solo
     * intermedio; ForumPost no pertenece a Project directamente).
     */
    public function forumPosts(): HasManyThrough
    {
        return $this->hasManyThrough(ForumPost::class, ForumThread::class);
    }

    /**
     * Conveniencia para el panel de administración: el cronograma de
     * StudentPhaseSchedule vive en Phase, no en Project directamente.
     */
    public function studentPhaseSchedules(): HasManyThrough
    {
        return $this->hasManyThrough(StudentPhaseSchedule::class, Phase::class);
    }

    /**
     * Conveniencia para el panel de administración: las evidencias esperadas
     * viven en Phase, no en Project directamente. Hito 2: es el punto de
     * entrada para gestionar entregas y evaluación por evidencia.
     */
    public function expectedEvidences(): HasManyThrough
    {
        return $this->hasManyThrough(ExpectedEvidence::class, Phase::class);
    }

    /**
     * Solo las filas "de proyecto completo" (phase_id null) -- Tracking
     * (Hito 4) también guarda una fila por fase, pero esa vista agregada
     * por estudiante en /academia solo necesita el resumen del proyecto.
     */
    public function studentProgress(): HasMany
    {
        return $this->hasMany(StudentProgress::class)->whereNull('phase_id');
    }
}
