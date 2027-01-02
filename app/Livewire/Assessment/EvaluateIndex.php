<?php

declare(strict_types=1);

namespace App\Livewire\Assessment;

use App\Livewire\Assessment\Concerns\ListsActivityStudents;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Elegir rúbrica, actividad y estudiante. */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class EvaluateIndex extends Component
{
    use ListsActivityStudents;

    #[Url(as: 'rubrica')]
    public string $rubric = '';

    #[Url(as: 'campo')]
    public string $field = '';

    #[Url(as: 'ciclo')]
    public string $cycle = '';

    #[Url(as: 'grado')]
    public string $grade = '';

    #[Url(as: 'periodo')]
    public string $period = '';

    public function mount(): void
    {
        $this->authorize('submissions.evaluate');
    }

    public function filter(string $name, string $value): void
    {
        abort_unless(in_array($name, ['field', 'cycle', 'grade', 'period'], true), 400);
        $this->{$name} = ctype_digit($value) ? $value : '';
        $this->rubric = $this->activity = '';
    }

    public function updatedRubric(): void
    {
        $this->activity = '';
    }

    public function render()
    {
        $this->authorize('submissions.evaluate');

        $rubrics = Rubric::query()
            ->withTrashed()
            ->whereHas('expectedEvidences.phase.project', fn ($q) => $q->editableBy(auth()->user()))
            ->when($this->field !== '', fn ($q) => $q->where('thinking_field_id', $this->field))
            ->when($this->cycle !== '', fn ($q) => $q->where('cycle_id', $this->cycle))
            ->when($this->grade !== '', fn ($q) => $q->where('school_grade_id', $this->grade))
            ->when($this->period !== '', fn ($q) => $q->where('semester', $this->period))
            ->orderBy('name')
            ->get();

        $selected = $rubrics->firstWhere('uuid', $this->rubric) ?? $rubrics->first();
        $activities = $selected === null ? collect() : $this->activities(fn ($q) => $q->where('rubric_id', $selected->id));
        $current = $this->currentActivity($activities);

        return view('livewire.assessment.evaluate-index', [
            'rubrics' => $rubrics,
            'selected' => $selected,
            'activities' => $activities,
            'current' => $current,
            'students' => $this->studentsOf($current),
            'cycleOptions' => ['' => 'Todos'] + Cycle::query()->orderBy('order')->pluck('name', 'id')->all(),
            'fieldOptions' => ['' => 'Todos'] + ThinkingField::query()->orderBy('order')->pluck('name', 'id')->all(),
            'gradeOptions' => ['' => 'Todos'] + SchoolGrade::query()->where('is_active', true)->orderBy('level')->pluck('name', 'id')->all(),
            'periodOptions' => ['' => 'Todos'] + Rubric::PERIODS,
        ]);
    }
}
