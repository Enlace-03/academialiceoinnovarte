<?php

declare(strict_types=1);

namespace App\Modules\Project\Actions;

use App\Modules\Project\Events\ProjectPublished;
use App\Modules\Project\Models\Project;

/**
 * Publicar/despublicar. Pasar de borrador a publicado avisa a los estudiantes
 * (ProjectPublished). Autoriza quien la invoca (ProjectPolicy::update).
 */
final class SetProjectStatusAction
{
    public function execute(Project $project, string $status): Project
    {
        $publishing = $status === 'published' && $project->status !== 'published';
        $project->update(['status' => $status]);

        if ($publishing) {
            ProjectPublished::dispatch($project);
        }

        return $project;
    }
}
