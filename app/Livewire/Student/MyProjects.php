<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectActivitySummary;
use App\Modules\Project\Support\ProjectTypes;
use App\Modules\Tracking\Models\StudentProgress;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Listado de proyectos del ciclo del estudiante, con su estado y fecha
 * (ResolveStudentActivitiesAction) y el avance precalculado por Tracking.
 *
 * status='published' explícito: este query no pasa por ProjectPolicy. Sin
 * grado asignado, lista vacía (fail-closed, igual que canAccessProject).
 */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class MyProjects extends Component
{
    /** 'terminados' o un tipo de proyecto; cualquier otro valor equivale a todos. */
    #[Url(as: 'ver')]
    public string $filter = '';

    public function showOnly(string $filter): void
    {
        $this->filter = $filter;
    }

    public function projects(): Collection
    {
        $cycleId = auth()->user()->schoolGrade?->cycle_id;

        if ($cycleId === null) {
            return new Collection();
        }

        return Project::query()
            ->forGrade(auth()->user()->schoolGrade)
            ->where('status', 'published')
            ->with('createdBy')
            ->orderByDesc('year')
            ->orderByDesc('semester')
            ->orderBy('title')
            ->get();
    }

    /**
     * Indexado por project_id -- una fila StudentProgress por proyecto
     * (phase_id null es la fila "del proyecto completo").
     */
    public function progressByProject(Collection $projects): Collection
    {
        return StudentProgress::query()
            ->where('student_id', auth()->id())
            ->whereIn('project_id', $projects->pluck('id'))
            ->whereNull('phase_id')
            ->get()
            ->keyBy('project_id');
    }

    public function render()
    {
        $projects = $this->projects();
        $activities = app(ResolveStudentActivitiesAction::class)
            ->execute(auth()->user(), $projects)
            ->groupBy(fn (array $a): int => $a['project']->id);

        $summaries = $projects->mapWithKeys(fn ($project) => [
            $project->id => ProjectActivitySummary::from($activities->get($project->id, collect())),
        ]);

        // Solo se ofrecen los tipos que el estudiante tiene.
        $types = array_intersect_key(ProjectTypes::ALL, $projects->pluck('type', 'type')->all());
        $filter = isset($types[$this->filter]) || $this->filter === 'terminados' ? $this->filter : '';

        return view('livewire.student.my-projects', [
            'types' => $types,
            'active' => $filter,
            'projects' => match (true) {
                $filter === 'terminados' => $projects->filter(fn ($project) => $summaries[$project->id]->finished),
                $filter !== '' => $projects->where('type', $filter),
                default => $projects,
            },
            'hasProjects' => $projects->isNotEmpty(),
            'summaries' => $summaries,
            'progressByProject' => $this->progressByProject($projects),
        ]);
    }
}
