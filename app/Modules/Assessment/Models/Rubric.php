<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Models;

use App\Modules\Institution\Models\Institution;
use Database\Factories\RubricFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Project\Models\ExpectedEvidence;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Banco de rúbricas reutilizable entre proyectos — decisión confirmada del
 * Hito 2: Rubric NO se ata a Project ni a Phase. Se vincula a un uso puntual
 * indirectamente vía ExpectedEvidence::rubric_id.
 */
#[Fillable(['institution_id', 'name', 'description', 'created_by_user_id', 'type', 'thinking_field_id', 'cycle_id', 'school_grade_id', 'semester'])]
class Rubric extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /** 'semester' en pantalla: Figma lo llama periodo. */
    public const PERIODS = [1 => 'Primer periodo', 2 => 'Segundo periodo'];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function hasEvaluations(): bool
    {
        return EvaluationResult::query()
            ->whereIn('rubric_criterion_id', $this->criteria()->withTrashed()->pluck('id'))
            ->exists();
    }

    /** "Ciclo Proyectivo · Grado 1 · Primer periodo"; lo que no esté, se omite. */
    public function metaLine(): string
    {
        return collect([
            $this->cycle ? 'Ciclo '.$this->cycle->name : null,
            $this->schoolGrade ? 'Grado '.$this->schoolGrade->level : null,
            self::PERIODS[$this->semester] ?? null,
        ])->filter()->implode(' · ');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function thinkingField(): BelongsTo
    {
        return $this->belongsTo(ThinkingField::class);
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function schoolGrade(): BelongsTo
    {
        return $this->belongsTo(SchoolGrade::class);
    }

    public function expectedEvidences(): HasMany
    {
        return $this->hasMany(ExpectedEvidence::class);
    }

    protected static function newFactory(): RubricFactory
    {
        return RubricFactory::new();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(RubricCriterion::class)->orderBy('position');
    }
}
