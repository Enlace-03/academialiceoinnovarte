<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Models\User;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Policies\ProjectPolicy;

/** Quién puede abrir los archivos de un proyecto (portada y materiales). */
final class ProjectVisibility
{
    public static function allows(User $user, Project $project): bool
    {
        $policy = app(ProjectPolicy::class);

        if ($policy->view($user, $project)) {
            return true;
        }

        return $user->hasRole('parent')
            && $user->children()->get()->contains(fn (User $child) => $policy->viewAsGuardian($user, $project, $child));
    }
}
