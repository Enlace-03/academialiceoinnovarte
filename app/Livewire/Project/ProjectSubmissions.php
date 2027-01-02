<?php

declare(strict_types=1);

namespace App\Livewire\Project;

use App\Models\User;
use App\Modules\Assessment\Actions\ListActivityStudentsAction;
use App\Modules\Assessment\Actions\RegisterSubmissionAction;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectStudents;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Entregas de un proyecto, actividad por actividad, y registrar las hechas en clase. */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class ProjectSubmissions extends Component
{
    #[Locked]
    public string $uuid;

    #[Url(as: 'actividad')]
    public string $activity = '';

    #[Locked]
    public ?string $registering = null;

    public string $note = '';

    public bool $replaceDraft = false;

    public function mount(Project $project): void
    {
        $this->uuid = $project->uuid;
        $this->project();
    }

    private function project(): Project
    {
        $project = Project::query()->where('uuid', $this->uuid)->firstOrFail();
        $this->authorize('viewAsStaff', $project);

        return $project;
    }

    private function canRegister(Project $project): bool
    {
        return auth()->user()->can('update', $project) && auth()->user()->can('submissions.evaluate');
    }

    private function activities(Project $project): Collection
    {
        return $project->phases()->with('expectedEvidences')->get()
            ->flatMap(fn ($phase) => $phase->expectedEvidences->sortBy('id')->each->setRelation('phase', $phase->setRelation('project', $project)))
            ->values();
    }

    private function current(Collection $activities): ?ExpectedEvidence
    {
        return $activities->firstWhere('uuid', $this->activity) ?? $activities->first();
    }

    /** El estudiante de la ventana: activo y con acceso al proyecto. */
    private function student(Project $project, string $uuid): User
    {
        abort_unless($this->canRegister($project), 403);

        return ProjectStudents::query($project)->where('uuid', $uuid)->firstOrFail();
    }

    private function draftOf(ExpectedEvidence $evidence, User $student): bool
    {
        return Submission::query()->where('expected_evidence_id', $evidence->id)->where('student_id', $student->id)->where('status', 'draft')->exists();
    }

    public function askRegister(string $uuid): void
    {
        $this->student($this->project(), $uuid);
        $this->reset('note', 'replaceDraft');
        $this->resetValidation();
        $this->registering = $uuid;
    }

    public function close(): void
    {
        $this->registering = null;
    }

    public function register(): void
    {
        $project = $this->project();
        $student = $this->student($project, (string) $this->registering);
        $evidence = $this->current($this->activities($project));
        abort_if($evidence === null, 404);

        $existing = Submission::query()->where('expected_evidence_id', $evidence->id)->where('student_id', $student->id)->first();
        abort_if($existing !== null && $existing->status !== 'draft', 403);

        $this->validate(['note' => ['nullable', 'string', 'max:2000']], [], ['note' => 'nota']);

        // Un borrador solo lo ve su autor: reemplazarlo lo borra, y se pide confirmación.
        if ($existing !== null && ! $this->replaceDraft) {
            throw ValidationException::withMessages(['replaceDraft' => 'Marca la casilla para reemplazar el borrador, o cancela.']);
        }

        $submission = app(RegisterSubmissionAction::class)->execute($evidence, $student, [
            'text_content' => trim($this->note) ?: null,
            'attachments' => [],
        ]);

        $this->redirectRoute('portal.evaluate.show', $submission, navigate: true);
    }

    public function render()
    {
        $project = $this->project()->load('schoolGrade', 'rubric');
        $activities = $this->activities($project);
        $current = $this->current($activities);
        $rows = $current === null ? collect() : app(ListActivityStudentsAction::class)->execute($current);
        (new \Illuminate\Database\Eloquent\Collection($rows->pluck('submission')->filter()->all()))->load('attachments');

        $toRegister = $this->registering === null ? null : $this->student($project, $this->registering);

        return view('livewire.project.project-submissions', [
            'project' => $project,
            'activities' => $activities,
            'current' => $current,
            'rows' => $rows,
            'canRegister' => $this->canRegister($project),
            'toRegister' => $toRegister,
            'hasDraft' => $toRegister !== null && $current !== null && $this->draftOf($current, $toRegister),
        ]);
    }
}
