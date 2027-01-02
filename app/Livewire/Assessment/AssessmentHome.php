<?php

declare(strict_types=1);

namespace App\Livewire\Assessment;

use App\Livewire\Assessment\Concerns\DeletesRubrics;
use App\Livewire\Assessment\Concerns\QueriesRubrics;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\ThinkingField;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** "Sistema de evaluación": accesos y rúbricas recientes. */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class AssessmentHome extends Component
{
    use DeletesRubrics, QueriesRubrics;

    #[Url(as: 'ciclo')]
    public string $cycle = '';

    #[Url(as: 'campo')]
    public string $field = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Rubric::class);
    }

    public function filter(string $name, string $value): void
    {
        abort_unless(in_array($name, ['cycle', 'field'], true), 400);
        $this->{$name} = ctype_digit($value) ? $value : '';
    }

    public function render()
    {
        $this->authorize('viewAny', Rubric::class);

        $rubrics = $this->rubricCards()
            ->when($this->cycle !== '', fn ($q) => $q->where('cycle_id', $this->cycle))
            ->when($this->field !== '', fn ($q) => $q->where('thinking_field_id', $this->field))
            ->limit(2)
            ->get();

        return view('livewire.assessment.home', [
            'rubrics' => $rubrics,
            'pending' => $this->pendingCounts($rubrics),
            'cycleOptions' => ['' => 'Todos'] + Cycle::query()->orderBy('order')->pluck('name', 'id')->all(),
            'fieldOptions' => ['' => 'Todos'] + ThinkingField::query()->orderBy('order')->pluck('name', 'id')->all(),
            'toDelete' => $this->deleting ? $this->deletableRubric($this->deleting) : null,
        ]);
    }
}
