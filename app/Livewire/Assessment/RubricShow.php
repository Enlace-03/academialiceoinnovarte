<?php

declare(strict_types=1);

namespace App\Livewire\Assessment;

use App\Livewire\Assessment\Concerns\DeletesRubrics;
use App\Livewire\Assessment\Concerns\ListsActivityStudents;
use App\Modules\Assessment\Models\Rubric;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class RubricShow extends Component
{
    use DeletesRubrics, ListsActivityStudents;

    #[Locked]
    public string $uuid;

    public function mount(Rubric $rubric): void
    {
        $this->uuid = $rubric->uuid;
        $this->rubric();
    }

    private function rubric(): Rubric
    {
        $rubric = Rubric::query()->where('uuid', $this->uuid)->firstOrFail();
        $this->authorize('view', $rubric);

        return $rubric;
    }

    protected function afterRubricDeleted(): void
    {
        session()->flash('rubric-notice', 'Rúbrica eliminada.');
        $this->redirectRoute('portal.rubrics', navigate: true);
    }

    public function render()
    {
        // Recién eliminada: ya redirige, no hay nada que mostrar.
        if (Rubric::onlyTrashed()->where('uuid', $this->uuid)->exists()) {
            return '<div></div>';
        }

        $rubric = $this->rubric()->load(['cycle', 'schoolGrade', 'createdBy:id,name', 'criteria' => fn ($q) => $q->orderBy('position')->orderBy('id')]);
        $activities = $this->activities(fn ($q) => $q->where('rubric_id', $rubric->id));
        $current = $this->currentActivity($activities);

        return view('livewire.assessment.rubric-show', [
            'rubric' => $rubric,
            'activities' => $activities,
            'current' => $current,
            'students' => $this->studentsOf($current),
            'toDelete' => $this->deleting ? $this->deletableRubric($this->deleting) : null,
        ]);
    }
}
