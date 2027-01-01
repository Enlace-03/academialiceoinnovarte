<?php

declare(strict_types=1);

namespace App\Livewire\Assessment\Concerns;

use App\Modules\Assessment\Actions\ListActivityStudentsAction;
use App\Modules\Project\Models\ExpectedEvidence;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/** Lista de estudiantes de una actividad, con sus píldoras. Parcial: assessment.partials.students. */
trait ListsActivityStudents
{
    #[Url(as: 'actividad')]
    public string $activity = '';

    #[Url(as: 'ver')]
    public string $tab = 'todos';

    public function showTab(string $tab): void
    {
        $this->tab = in_array($tab, ['pendientes', 'calificados', 'todos'], true) ? $tab : 'todos';
    }

    /** Actividades de proyectos que la persona puede evaluar, filtradas por la consulta dada. */
    private function activities(callable $constrain): Collection
    {
        if (! auth()->user()->can('submissions.evaluate')) {
            return collect();
        }

        return ExpectedEvidence::query()
            ->whereHas('phase.project', fn ($q) => $q->editableBy(auth()->user()))
            ->tap($constrain)
            ->with('phase.project')
            ->withCount(['submissions as pending_count' => fn ($q) => $q->where('status', 'submitted')])
            ->latest('id')
            ->get();
    }

    /** La elegida; si no hay, la primera con entregas por calificar. */
    private function currentActivity(Collection $activities): ?ExpectedEvidence
    {
        return $activities->firstWhere('uuid', $this->activity)
            ?? $activities->first(fn (ExpectedEvidence $e) => $e->pending_count > 0)
            ?? $activities->first();
    }

    /** @return array{rows: Collection, all: Collection, counts: array<string, int>} */
    private function studentsOf(?ExpectedEvidence $activity): array
    {
        $all = $activity === null ? collect() : app(ListActivityStudentsAction::class)->execute($activity);
        $graded = $all->whereIn('state', ['evaluated', 'returned']);
        $pending = $all->where('state', 'submitted');

        return [
            'rows' => match ($this->tab) {
                'pendientes' => $pending->values(),
                'calificados' => $graded->values(),
                default => $all,
            },
            'all' => $all,
            'counts' => ['pendientes' => $pending->count(), 'calificados' => $graded->count(), 'todos' => $all->count()],
        ];
    }
}
