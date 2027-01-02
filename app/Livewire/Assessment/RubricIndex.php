<?php

declare(strict_types=1);

namespace App\Livewire\Assessment;

use App\Livewire\Assessment\Concerns\DeletesRubrics;
use App\Livewire\Assessment\Concerns\QueriesRubrics;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class RubricIndex extends Component
{
    use DeletesRubrics, QueriesRubrics;

    private const PER_PAGE = 12;

    #[Url(as: 'ciclo')]
    public string $cycle = '';

    #[Url(as: 'campo')]
    public string $field = '';

    #[Url(as: 'grado')]
    public string $grade = '';

    #[Url(as: 'periodo')]
    public string $period = '';

    public int $perPage = self::PER_PAGE;

    public function mount(): void
    {
        $this->authorize('viewAny', Rubric::class);
    }

    public function filter(string $name, string $value): void
    {
        abort_unless(in_array($name, ['cycle', 'field', 'grade', 'period'], true), 400);
        $this->{$name} = ctype_digit($value) ? $value : '';
        $this->perPage = self::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    public function render()
    {
        $this->authorize('viewAny', Rubric::class);

        $query = $this->rubricCards()
            ->when($this->cycle !== '', fn ($q) => $q->where('cycle_id', $this->cycle))
            ->when($this->field !== '', fn ($q) => $q->where('thinking_field_id', $this->field))
            ->when($this->grade !== '', fn ($q) => $q->where('school_grade_id', $this->grade))
            ->when($this->period !== '', fn ($q) => $q->where('semester', $this->period));

        $total = (clone $query)->count();
        $rubrics = $query->limit($this->perPage)->get();
        $grades = SchoolGrade::query()->where('is_active', true)->orderBy('level')->get();

        return view('livewire.assessment.rubric-index', [
            'rubrics' => $rubrics,
            'total' => $total,
            'pending' => $this->pendingCounts($rubrics),
            'cycleOptions' => ['' => 'Todos'] + Cycle::query()->orderBy('order')->pluck('name', 'id')->all(),
            'fieldOptions' => ['' => 'Todos'] + ThinkingField::query()->orderBy('order')->pluck('name', 'id')->all(),
            'gradeOptions' => ['' => 'Todos'] + $grades->mapWithKeys(fn ($g) => [$g->id => $g->name])->all(),
            'periodOptions' => ['' => 'Todos'] + Rubric::PERIODS,
            'toDelete' => $this->deleting ? $this->deletableRubric($this->deleting) : null,
        ]);
    }
}
