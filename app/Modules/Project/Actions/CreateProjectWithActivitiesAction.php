<?php

declare(strict_types=1);

namespace App\Modules\Project\Actions;

use App\Models\User;
use App\Modules\Project\Concerns\SavesProjectFromForm;
use App\Modules\Project\Events\ProjectPublished;
use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

/** El proyecto queda publicado, con una evidencia por actividad. */
final class CreateProjectWithActivitiesAction
{
    use SavesProjectFromForm;

    public function execute(User $actor, array $data): Project
    {
        Gate::forUser($actor)->authorize('create', Project::class);
        $this->validateForm($data, null);

        try {
            $project = DB::transaction(function () use ($actor, $data): Project {
                $project = Project::create([
                    ...$this->projectAttributes($data),
                    'structure' => $data['structure'],
                    'status' => 'published',
                    'created_by_user_id' => $actor->id,
                ]);
                $project->thinkingFields()->sync([(int) $data['fieldId']]);
                $phases = $project->phases()->get()->keyBy('order');

                foreach (array_values($data['activities']) as $i => $activity) {
                    $phase = $data['structure'] === 'fases'
                        ? $phases[(int) $activity['phase']]
                        : Phase::create(['project_id' => $project->id, 'name' => $this->phaseName($activity), 'order' => $i + 1]);

                    $phase->expectedEvidences()->create($this->evidenceAttributes($activity, (int) $data['rubricId']));
                }

                $this->saveFiles($project, $data);

                return $project;
            });
        } catch (Throwable $e) {
            $this->discardWritten();

            throw $e;
        }

        ProjectPublished::dispatch($project);

        return $project;
    }
}
