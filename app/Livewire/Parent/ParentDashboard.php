<?php

declare(strict_types=1);

namespace App\Livewire\Parent;

use App\Modules\Community\Actions\ListInboxAction;
use App\Livewire\Parent\Concerns\SelectsChild;
use App\Modules\Community\Actions\ResolveMonthEventMarksAction;
use App\Modules\Community\Models\StaffPost;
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

        return view('livewire.parent.parent-dashboard', [
            'children' => $children,
            'child' => $child,
            'upcoming' => $upcoming,
            'agendaPending' => app(\App\Modules\Assessment\Actions\ListAgendaNotesAction::class)->pending(auth()->user(), $child),
            'chats' => app(ListInboxAction::class)->execute(auth()->user())->take(3),
            'publications' => StaffPost::query()->visibleTo(auth()->user())->latest()->orderByDesc('id')->limit(2)->get(),
            'monthMarks' => app(ResolveMonthEventMarksAction::class)->execute(auth()->user(), 'parent'),
            'projects' => Project::query()
                ->forGrade($child->schoolGrade)
                ->where('status', 'published')
                ->with('createdBy:id,name')
                ->latest()
                ->limit(2)
                ->get(),
            'fields' => app(AggregateThinkingFieldProgressAction::class)->execute($child),
        ]);
    }
}
