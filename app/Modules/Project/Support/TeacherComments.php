<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use Illuminate\Support\Collection;

/**
 * Comentarios y documentos del docente sobre las actividades de un proyecto,
 * del más nuevo al más viejo (de ResolveStudentActivitiesAction).
 */
final class TeacherComments
{
    public static function from(Collection $activities): Collection
    {
        return $activities
            ->map(fn (array $a): array => ['activity' => $a['evidence'], 'evaluation' => $a['submission']?->evaluations->first()])
            ->filter(fn (array $c): bool => $c['evaluation'] !== null
                && (filled($c['evaluation']->feedback) || $c['evaluation']->attachment !== null))
            ->sortByDesc(fn (array $c) => $c['evaluation']->evaluated_at)
            ->values();
    }
}
