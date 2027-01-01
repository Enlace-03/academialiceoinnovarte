<?php

declare(strict_types=1);

namespace App\Modules\Project\Actions;

use App\Models\User;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Actividades del estudiante con fecha dentro del rango y sin entregar (las
 * devueltas siguen pendientes). Sale de ResolveStudentActivitiesAction, así que
 * solo cuentan proyectos publicados a los que tiene acceso. $from/$to son
 * fechas simples.
 */
class ResolvePendingEvidencesForStudentAction
{
    /**
     * @return Collection<int, array{evidence: \App\Modules\Project\Models\ExpectedEvidence, project: \App\Modules\Project\Models\Project, phase_name: string, due_date: Carbon}>
     */
    public function execute(User $student, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $from = ($from ?? Carbon::parse(SchoolClock::today()->toDateString()))->toDateString();
        $to = $to?->toDateString();

        return app(ResolveStudentActivitiesAction::class)
            ->execute($student)
            ->filter(fn (array $a): bool => $a['due_date'] !== null
                && ! in_array($a['state'], ['delivered', 'graded'], true)
                && $a['due_date']->toDateString() >= $from
                && ($to === null || $a['due_date']->toDateString() <= $to))
            ->sortBy(fn (array $a): string => $a['due_date']->toDateString())
            ->map(fn (array $a): array => [
                'evidence' => $a['evidence'],
                'project' => $a['project'],
                'phase_name' => $a['phase']->name,
                'due_date' => $a['due_date'],
            ])
            ->values();
    }
}
