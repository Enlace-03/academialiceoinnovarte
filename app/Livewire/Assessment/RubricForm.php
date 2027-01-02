<?php

declare(strict_types=1);

namespace App\Livewire\Assessment;

use App\Modules\Assessment\Actions\CreateRubricAction;
use App\Modules\Assessment\Actions\UpdateRubricAction;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Support\LevelLook;
use App\Modules\Assessment\Support\RubricData;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Project\Support\ProjectTypes;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class RubricForm extends Component
{
    #[Locked]
    public ?string $uuid = null;

    /** Con evaluaciones guardadas solo se corrigen textos. */
    #[Locked]
    public bool $frozen = false;

    public string $type = 'abp';

    public string $name = '';

    public string $fieldId = '';

    public string $cycleId = '';

    public string $gradeId = '';

    public string $period = '';

    public string $notes = '';

    /** @var array<int, array{id: ?int, key: string, name: string, levels: array<string, string>}> */
    public array $criteria = [];

    public function mount(?Rubric $rubric = null): void
    {
        if ($rubric === null || ! $rubric->exists) {
            $this->authorize('create', Rubric::class);
            $this->criteria = [$this->blank(), $this->blank(), $this->blank()];

            return;
        }

        $this->authorize('update', $rubric);
        $this->uuid = $rubric->uuid;
        $this->frozen = $rubric->hasEvaluations();
        $this->type = (string) $rubric->type;
        $this->name = $rubric->name;
        $this->fieldId = (string) $rubric->thinking_field_id;
        $this->cycleId = (string) $rubric->cycle_id;
        $this->gradeId = (string) $rubric->school_grade_id;
        $this->period = (string) $rubric->semester;
        $this->notes = (string) $rubric->description;
        $this->criteria = $rubric->criteria()->orderBy('position')->orderBy('id')->get()->map(fn ($c): array => [
            'id' => $c->id,
            'key' => 'c'.$c->id,
            'name' => $c->name,
            'levels' => array_map(fn (string $key): string => (string) ($c->level_descriptions[$key] ?? ''), array_combine(array_keys(LevelLook::ALL), array_keys(LevelLook::ALL))),
        ])->all();
    }

    private function blank(): array
    {
        return ['id' => null, 'key' => 'n'.bin2hex(random_bytes(5)), 'name' => '', 'levels' => array_fill_keys(array_keys(LevelLook::ALL), '')];
    }

    public function updatedCycleId(): void
    {
        $this->gradeId = '';
    }

    public function addCriterion(): void
    {
        if (! $this->frozen && count($this->criteria) < RubricData::MAX_CRITERIA) {
            $this->criteria[] = $this->blank();
        }
    }

    public function removeCriterion(string $key): void
    {
        if (! $this->frozen && count($this->criteria) > 1) {
            $this->criteria = array_values(array_filter($this->criteria, fn (array $c): bool => $c['key'] !== $key));
        }
    }

    public function save(): void
    {
        $rubric = $this->uuid === null ? null : Rubric::query()->where('uuid', $this->uuid)->firstOrFail();
        $rubric === null ? $this->authorize('create', Rubric::class) : $this->authorize('update', $rubric);

        $rules = [
            'type' => ['required', Rule::in(ProjectTypes::keys())],
            'name' => ['required', 'string', 'max:150'],
            'fieldId' => ['required', 'exists:thinking_fields,id'],
            'cycleId' => ['required', 'exists:cycles,id'],
            'gradeId' => ['required', Rule::exists('school_grades', 'id')->where('cycle_id', $this->cycleId)],
            'period' => ['required', Rule::in(array_keys(Rubric::PERIODS))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'criteria' => ['required', 'array', 'min:1', 'max:'.RubricData::MAX_CRITERIA],
            'criteria.*.name' => ['required', 'string', 'max:150'],
            'criteria.*.levels.*' => ['required', 'string', 'max:500'],
        ];

        $this->validate($rules, [
            'criteria.*.name.required' => 'Escribe el criterio.',
            'criteria.*.levels.*.required' => 'Describe este nivel.',
        ], [
            'type' => 'tipo de proyecto', 'name' => 'nombre', 'fieldId' => 'campo de pensamiento', 'cycleId' => 'ciclo',
            'gradeId' => 'grado', 'period' => 'periodo', 'notes' => 'observaciones',
        ]);

        $data = [
            'name' => $this->name,
            'description' => $this->notes,
            'type' => $this->type,
            'thinking_field_id' => (int) $this->fieldId,
            'cycle_id' => (int) $this->cycleId,
            'school_grade_id' => (int) $this->gradeId,
            'semester' => (int) $this->period,
            'criteria' => $this->criteria,
        ];

        if ($rubric === null) {
            $rubric = app(CreateRubricAction::class)->execute(auth()->user(), $data);
        } else {
            app(UpdateRubricAction::class)->execute(auth()->user(), $rubric, $data);
        }

        $this->redirectRoute('portal.rubrics.show', $rubric, navigate: true);
    }

    public function render()
    {
        return view('livewire.assessment.rubric-form', [
            'fields' => ThinkingField::query()->orderBy('order')->get(),
            'cycles' => Cycle::query()->orderBy('order')->get(),
            'grades' => $this->cycleId === '' ? collect() : SchoolGrade::query()->where('cycle_id', $this->cycleId)->where('is_active', true)->orderBy('level')->get(),
        ]);
    }
}
