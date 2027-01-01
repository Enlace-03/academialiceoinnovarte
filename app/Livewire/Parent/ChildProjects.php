<?php

declare(strict_types=1);

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\SelectsChild;
use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectActivitySummary;
use App\Modules\Tracking\Models\StudentProgress;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Proyectos del hijo elegido, solo lectura. */
#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]
class ChildProjects extends Component
{
    use SelectsChild;

    public function render()
    {
        $children = $this->ownChildren();
        $child = $this->selectedChild($children);

        $projects = $child === null ? collect() : Project::query()
            ->where('cycle_id', $child->schoolGrade?->cycle_id)
            ->where('status', 'published')
            ->with('createdBy')
            ->orderByDesc('year')->orderByDesc('semester')->orderBy('title')
            ->get();

        $activities = $child === null ? collect() : app(ResolveStudentActivitiesAction::class)
            ->execute($child, $projects)
            ->groupBy(fn (array $a): int => $a['project']->id);

        return view('livewire.parent.child-projects', [
            'children' => $children,
            'child' => $child,
            'projects' => $projects,
            'summaries' => $projects->mapWithKeys(fn ($p) => [$p->id => ProjectActivitySummary::from($activities->get($p->id, collect()))]),
            'progressByProject' => $child === null ? collect() : StudentProgress::query()
                ->where('student_id', $child->id)
                ->whereIn('project_id', $projects->pluck('id'))
                ->whereNull('phase_id')
                ->get()
                ->keyBy('project_id'),
        ]);
    }
}
