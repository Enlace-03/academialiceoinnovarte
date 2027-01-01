<?php

declare(strict_types=1);

namespace App\Modules\Project\Actions;

use App\Models\User;
use App\Modules\Assessment\Models\Evaluation;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Project\Concerns\SavesProjectFromForm;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Project;
use App\Modules\Tracking\Jobs\RecalculateStudentProgressJob;
use App\Modules\Tracking\Models\StudentProgress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Con entregas empezadas no se cambian ciclo ni grado ni se quita esa
 * actividad; con evaluaciones, tampoco la rúbrica. La organización nunca.
 */
final class UpdateProjectWithActivitiesAction
{
    use SavesProjectFromForm;

    public function execute(User $actor, Project $project, array $data): void
    {
        Gate::forUser($actor)->authorize('update', $project);
        abort_unless($project->fitsSimpleForm(), 403);
        $this->validateForm($data, $project);

        try {
            [$replaced, $changed] = DB::transaction(function () use ($project, $data): array {
                $project = Project::query()->lockForUpdate()->findOrFail($project->id);
                $evidences = ExpectedEvidence::query()
                    ->whereIn('phase_id', $project->phases()->pluck('id'))
                    ->with('phase')
                    ->get()
                    ->keyBy('id');
                $started = Submission::query()->whereIn('expected_evidence_id', $evidences->keys())->lockForUpdate()->pluck('expected_evidence_id')->unique();
                $kept = collect($data['activities'])->pluck('id')->filter()->map(fn ($id) => (int) $id);
                $this->assertAllowed($project, $data, $evidences, $started, $kept);

                $project->update($this->projectAttributes($data));
                $project->thinkingFields()->sync([(int) $data['fieldId']]);

                $phases = $project->phases()->get()->keyBy('order');
                $nextOrder = (int) Phase::withTrashed()->where('project_id', $project->id)->max('order') + 1;
                $changed = false;

                foreach (array_values($data['activities']) as $activity) {
                    $attributes = $this->evidenceAttributes($activity, (int) $data['rubricId']);
                    $evidence = isset($activity['id']) ? $evidences[(int) $activity['id']] : null;
                    $phase = $project->structure === 'fases' ? $phases[(int) $activity['phase']] : null;

                    if ($evidence === null) {
                        $phase ??= Phase::create(['project_id' => $project->id, 'name' => $this->phaseName($activity), 'order' => $nextOrder++]);
                        $phase->expectedEvidences()->create($attributes);
                        $changed = true;

                        continue;
                    }

                    if ($phase === null) {
                        $evidence->phase->update(['name' => $this->phaseName($activity)]);
                    } elseif ($evidence->phase_id !== $phase->id) {
                        $attributes['phase_id'] = $phase->id;
                        $changed = true;
                    }

                    $evidence->update($attributes);
                }

                foreach ($evidences->except($kept->all()) as $removed) {
                    $removed->delete();
                    $changed = true;

                    if ($project->structure === 'libre') {
                        $removed->phase->delete();
                    }
                }

                return [$this->saveFiles($project, $data), $changed];
            });
        } catch (Throwable $e) {
            $this->discardWritten();

            throw $e;
        }

        $this->deleteReplaced($replaced);

        if ($changed) {
            $project->refresh();
            StudentProgress::query()->where('project_id', $project->id)->with('student')->get()
                ->pluck('student')->filter()->unique('id')
                ->each(fn (User $student) => RecalculateStudentProgressJob::dispatch($student, $project));
        }
    }

    private function assertAllowed(Project $project, array $data, Collection $evidences, Collection $started, Collection $kept): void
    {
        if ($kept->diff($evidences->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['activities' => 'Una actividad no es de este proyecto.']);
        }

        if ($started->isNotEmpty() && ((int) $data['cycleId'] !== $project->cycle_id || (int) $data['gradeId'] !== $project->school_grade_id)) {
            throw ValidationException::withMessages(['gradeId' => 'Ya hay entregas: no se puede cambiar el ciclo ni el grado.']);
        }

        if ($started->diff($kept)->isNotEmpty()) {
            throw ValidationException::withMessages(['activities' => 'No puedes quitar una actividad que ya tiene entregas.']);
        }

        if ((int) $data['rubricId'] !== $project->rubric_id && Evaluation::query()
            ->whereHas('submission', fn ($q) => $q->whereIn('expected_evidence_id', $evidences->keys()))->exists()) {
            throw ValidationException::withMessages(['rubricId' => 'Ya hay evaluaciones: no se puede cambiar la rúbrica.']);
        }
    }
}
