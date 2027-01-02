<?php

declare(strict_types=1);

namespace App\Livewire\Project;

use App\Modules\Assessment\Models\Submission;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectTypes;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Proyectos creados: el docente ve los suyos; directivos, todos. */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class ProjectIndex extends Component
{
    private const PER_PAGE = 10;

    #[Url(as: 'ver')]
    public string $filter = 'todos';

    public int $perPage = self::PER_PAGE;

    public function mount(): void
    {
        $this->authorize('viewAny', Project::class);
    }

    public function showOnly(string $filter): void
    {
        $this->filter = in_array($filter, ['todos', 'cerrados', ...ProjectTypes::keys()], true) ? $filter : 'todos';
        $this->perPage = self::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    public function render()
    {
        $this->authorize('viewAny', Project::class);
        $user = auth()->user();
        $today = SchoolClock::today()->toDateString();
        $all = $user->hasPermissionTo('projects.view.all');

        $query = Project::query()
            ->when(! $all, fn ($q) => $q->where('created_by_user_id', $user->id))
            ->when(in_array($this->filter, ProjectTypes::keys(), true), fn ($q) => $q->where('type', $this->filter))
            ->when($this->filter === 'cerrados', fn ($q) => $q->whereDate('closes_on', '<', $today));

        $total = (clone $query)->count();

        $projects = $query
            ->with(['thinkingFields', 'schoolGrade', 'cycle', 'createdBy:id,name'])
            // Abiertos primero, por fecha de cierre; sin fecha, al final de los abiertos.
            ->orderByRaw('(closes_on is not null and closes_on < ?)', [$today])
            ->orderByRaw('closes_on is null')
            ->orderBy('closes_on')
            ->orderByDesc('id')
            ->limit($this->perPage)
            ->get();

        return view('livewire.project.project-index', [
            'projects' => $projects,
            'total' => $total,
            'showAuthor' => $all,
            'pending' => $this->pendingCounts($projects),
        ]);
    }

    private function pendingCounts(Collection $projects): ?Collection
    {
        if (! auth()->user()->can('submissions.evaluate')) {
            return null;
        }

        return Submission::query()
            ->where('submissions.status', 'submitted')
            ->join('expected_evidences', 'expected_evidences.id', '=', 'submissions.expected_evidence_id')
            ->join('phases', 'phases.id', '=', 'expected_evidences.phase_id')
            ->whereNull('expected_evidences.deleted_at')
            ->whereIn('phases.project_id', $projects->pluck('id'))
            ->groupBy('phases.project_id')
            ->selectRaw('phases.project_id as project, COUNT(*) as total')
            ->pluck('total', 'project');
    }
}
