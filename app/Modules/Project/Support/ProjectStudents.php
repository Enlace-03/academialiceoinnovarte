<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Models\User;
use App\Modules\Project\Models\Project;
use Illuminate\Database\Eloquent\Builder;

/** Estudiantes activos con acceso a un proyecto (la misma regla que canAccessProject). */
final class ProjectStudents
{
    public static function query(Project $project): Builder
    {
        return User::query()
            ->role('student')
            ->active()
            ->whereHas('schoolGrade', fn (Builder $q) => $q->where('cycle_id', $project->cycle_id))
            ->when($project->school_grade_id, fn (Builder $q, int $gradeId) => $q->where('school_grade_id', $gradeId));
    }
}
