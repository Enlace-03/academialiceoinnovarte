<?php

declare(strict_types=1);

namespace App\Livewire\Assessment;

use App\Modules\Assessment\Actions\EvaluateSubmissionAction;
use App\Modules\Assessment\Actions\ListActivityStudentsAction;
use App\Modules\Assessment\Models\Evaluation;
use App\Modules\Assessment\Models\RubricLevel;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Assessment\Support\LevelLook;
use App\Modules\Project\Support\ActivityDueDate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Evaluar una entrega; ya evaluada, se ve en lectura hasta pulsar "Editar". */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class EvaluateSubmission extends Component
{
    #[Locked]
    public string $uuid;

    /** La entrega que el docente vio: si cambia, no se guarda sobre la nueva. */
    #[Locked]
    public string $seenSubmittedAt = '';

    public bool $editing = true;

    /** @var array<int, string> criterion_id => clave del nivel */
    public array $levels = [];

    public string $overall = '';

    #[Locked]
    public bool $overallTouched = false;

    public string $observation = '';

    public string $feedback = '';

    public bool $saved = false;

    public function mount(Submission $submission): void
    {
        $this->uuid = $submission->uuid;
        $this->load();
    }

    private function submission(): Submission
    {
        $submission = Submission::query()->where('uuid', $this->uuid)->with('expectedEvidence.phase.project', 'student')->firstOrFail();
        $this->authorize('create', [Evaluation::class, $submission]);

        return $submission;
    }

    private function evaluation(Submission $submission): ?Evaluation
    {
        return $submission->evaluations()->where('evaluator_type', 'teacher')->with('results.rubricLevel', 'overallLevel', 'attachment')->first();
    }

    /** Llena el formulario con lo guardado. Una entrega reenviada se evalúa de nuevo. */
    private function load(): void
    {
        $submission = $this->submission();
        $evaluation = $this->evaluation($submission);

        $this->seenSubmittedAt = (string) $submission->submitted_at;
        $this->levels = $evaluation?->results->mapWithKeys(fn ($r) => [$r->rubric_criterion_id => $r->rubricLevel->key])->all() ?? [];
        $this->overall = (string) $evaluation?->consolidatedLevel()?->key;
        $this->overallTouched = $evaluation?->overall_level_id !== null;
        $this->observation = (string) $evaluation?->observation;
        $this->feedback = (string) $evaluation?->feedback;
        $this->editing = $evaluation === null || $submission->status === 'submitted';
    }

    public function edit(): void
    {
        $this->load();
        $this->editing = true;
        $this->saved = false;
    }

    public function cancel(): void
    {
        $this->load();
        $this->resetValidation();
    }

    /** La valoración general sigue al cálculo hasta que el docente la cambia. */
    public function updatedLevels(): void
    {
        if ($this->overallTouched) {
            return;
        }

        $criteria = $this->submission()->expectedEvidence->rubric?->criteria ?? collect();
        $chosen = collect($this->levels)->only($criteria->pluck('id'))->filter();

        if ($criteria->isEmpty() || $chosen->count() < $criteria->count()) {
            return;
        }

        $counts = $chosen->countBy();
        $tied = $counts->filter(fn (int $n) => $n === $counts->max())->keys();
        $this->overall = (string) RubricLevel::query()->whereIn('key', $tied)->orderBy('order')->value('key');
    }

    public function updatedOverall(): void
    {
        $this->overallTouched = true;
    }

    public function save(): void
    {
        $submission = $this->submission();
        $criteria = $submission->expectedEvidence->rubric?->criteria ?? collect();
        abort_if($criteria->isEmpty(), 403);

        $keys = implode(',', array_keys(LevelLook::ALL));
        $rules = [
            'overall' => ['required', 'in:'.$keys],
            'observation' => ['nullable', 'string', 'max:2000'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];

        foreach ($criteria as $criterion) {
            $rules["levels.{$criterion->id}"] = ['required', 'in:'.$keys];
        }

        $this->validate($rules, ['levels.*.required' => 'Elige el nivel de cada criterio.', 'overall.required' => 'Elige la valoración general.']);

        $ids = RubricLevel::query()->pluck('id', 'key');

        try {
            app(EvaluateSubmissionAction::class)->execute(
                auth()->user(),
                $submission,
                $criteria->mapWithKeys(fn ($c) => [$c->id => $ids[$this->levels[$c->id]]])->all(),
                trim($this->feedback) ?: null,
                overallLevelId: $ids[$this->overall],
                observation: $this->observation,
                seenSubmittedAt: $this->seenSubmittedAt ?: null,
            );
        } catch (ValidationException $e) {
            // El formulario queda como estaba; el aviso explica qué hacer.
            $this->addError('submission', collect($e->errors())->flatten()->first());

            return;
        }

        $this->load();
        $this->saved = true;
    }

    private function nextPending(Submission $submission): ?Submission
    {
        return app(ListActivityStudentsAction::class)->execute($submission->expectedEvidence)
            ->first(fn (array $row) => $row['state'] === 'submitted' && $row['student']->id !== $submission->student_id)['submission'] ?? null;
    }

    public function render()
    {
        $submission = $this->submission()->load('attachments', 'student.schoolGrade.cycle', 'expectedEvidence.rubric.createdBy:id,name');
        $evidence = $submission->expectedEvidence;
        $rubric = $evidence->rubric?->load(['criteria' => fn ($q) => $q->orderBy('position')->orderBy('id')]);
        $due = ActivityDueDate::forStudent($evidence, $submission->student_id);
        $delivered = $submission->submitted_at?->copy()->setTimezone(config('innovartec.timezone'));

        return view('livewire.assessment.evaluate-submission', [
            'submission' => $submission,
            'evidence' => $evidence,
            'project' => $evidence->phase->project,
            'rubric' => $rubric,
            'evaluation' => $this->evaluation($submission),
            'delivered' => $delivered,
            'late' => $due !== null && $delivered !== null && $delivered->toDateString() > $due->toDateString(),
            'next' => $this->editing ? null : $this->nextPending($submission),
        ]);
    }
}
