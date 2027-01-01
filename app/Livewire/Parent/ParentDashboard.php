<?php

declare(strict_types=1);

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\SelectsChild;
use App\Modules\Project\Actions\ResolvePendingEvidencesForStudentAction;
use App\Modules\Project\Models\Project;
use App\Modules\Tracking\Actions\AggregateThinkingFieldProgressAction;
use Livewire\Component;

/** Escritorio del acudiente: un hijo a la vez (SelectsChild). */
class ParentDashboard extends Component
{
    use SelectsChild;

    public function render()
    {
        $children = $this->ownChildren();
        $child = $this->selectedChild($children);

        if ($child === null) {
            return view('livewire.parent.parent-dashboard', ['children' => $children, 'child' => null]);
        }

        $pending = app(ResolvePendingEvidencesForStudentAction::class);
        $upcoming = $pending->execute($child);
        $month = $pending->execute($child, now()->startOfMonth(), now()->endOfMonth());

        return view('livewire.parent.parent-dashboard', [
            'children' => $children,
            'child' => $child,
            'upcoming' => $upcoming,
            'monthDates' => $month->map(fn (array $entry) => $entry['due_date']->toDateString())->all(),
            'projects' => Project::query()
                ->where('cycle_id', $child->schoolGrade?->cycle_id)
                ->where('status', 'published')
                ->with('createdBy:id,name')
                ->latest()
                ->limit(2)
                ->get(),
            'fields' => app(AggregateThinkingFieldProgressAction::class)->execute($child),
        ]);
    }
}
