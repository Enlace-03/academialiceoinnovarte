<?php

declare(strict_types=1);

namespace App\Livewire\Assessment\Concerns;

use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

trait QueriesRubrics
{
    private function rubricCards(): Builder
    {
        return Rubric::query()->with(['cycle', 'schoolGrade', 'createdBy:id,name'])->withCount('criteria')->latest()->orderByDesc('id');
    }

    /**
     * Por calificar de cada rúbrica, contando solo proyectos que la persona puede
     * evaluar. null si no evalúa.
     */
    private function pendingCounts(Collection $rubrics): ?Collection
    {
        $user = auth()->user();

        if (! $user->can('submissions.evaluate')) {
            return null;
        }

        return Submission::query()
            ->where('submissions.status', 'submitted')
            ->join('expected_evidences', 'expected_evidences.id', '=', 'submissions.expected_evidence_id')
            ->join('phases', 'phases.id', '=', 'expected_evidences.phase_id')
            ->join('projects', 'projects.id', '=', 'phases.project_id')
            ->whereNull('expected_evidences.deleted_at')
            ->whereNull('projects.deleted_at')
            ->when(! $user->hasPermissionTo('projects.update.all'), fn ($q) => $q->where('projects.created_by_user_id', $user->id))
            ->whereIn('expected_evidences.rubric_id', $rubrics->pluck('id'))
            ->groupBy('expected_evidences.rubric_id')
            ->selectRaw('expected_evidences.rubric_id as rubric, COUNT(*) as total')
            ->pluck('total', 'rubric');
    }
}
