<?php

declare(strict_types=1);

namespace App\Livewire\Project;

use App\Modules\Assessment\Models\Rubric;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Institution\Support\AcademicYear;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Project\Actions\CreateProjectWithActivitiesAction;
use App\Modules\Project\Actions\UpdateProjectWithActivitiesAction;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectGuides;
use App\Modules\Project\Support\ProjectStructure;
use App\Modules\Project\Support\ProjectTypes;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Crear y editar un proyecto. Las reglas viven en las Actions; aquí, solo el estado. */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class ProjectForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?string $uuid = null;

    public string $type = 'abp';

    public string $structure = 'libre';

    public string $title = '';

    public string $fieldId = '';

    public string $question = '';

    public string $cycleId = '';

    public string $gradeId = '';

    public string $startsOn = '';

    public string $closesOn = '';

    public string $rubricId = '';

    public string $guideId = '';

    /** @var array<int, array{id: ?int, key: string, text: string, due_date: string, formats: array, phase: string}> */
    public array $activities = [];

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $cover = null;

    public bool $removeCover = false;

    /** @var array<int, mixed> */
    public array $newFiles = [];

    /** @var array<int, mixed> */
    public array $uploads = [];

    /** @var array<int, string> */
    public array $links = [];

    public string $linkInput = '';

    /** @var array<int, int> */
    public array $removedMaterials = [];

    #[Locked]
    public ?string $created = null;

    public function mount(?Project $project = null): void
    {
        if ($project !== null && $project->exists) {
            $this->edit($project);

            return;
        }

        $this->authorize('create', Project::class);
        $asked = (string) request()->query('tipo');
        $this->type = in_array($asked, ProjectTypes::keys(), true) ? $asked : 'abp';
        $this->structure = ProjectStructure::default($this->type);
        $this->activities = [$this->blank()];

        $grades = TeacherGradeAssignment::query()->where('user_id', auth()->id())->where('year', AcademicYear::current())
            ->with('schoolGrade')->get()->pluck('schoolGrade')->filter();

        if ($grades->count() === 1) {
            $this->cycleId = (string) $grades->first()->cycle_id;
            $this->gradeId = (string) $grades->first()->id;
        }
    }

    private function edit(Project $project): void
    {
        $this->authorize('update', $project);

        // Guardar aquí algo más complejo perdería datos.
        if (! $project->fitsSimpleForm()) {
            $this->redirectRoute('filament.academic.resources.projects.edit', $project);

            return;
        }

        $this->uuid = $project->uuid;
        $this->type = $project->type;
        $this->structure = $project->structure;
        $this->title = $project->title;
        $this->fieldId = (string) $project->thinkingFields()->value('thinking_fields.id');
        $this->question = (string) $project->guiding_question;
        $this->cycleId = (string) $project->cycle_id;
        $this->gradeId = (string) $project->school_grade_id;
        $this->startsOn = (string) $project->starts_on?->toDateString();
        $this->closesOn = (string) $project->closes_on?->toDateString();
        $this->rubricId = (string) $project->rubric_id;
        $this->guideId = (string) $project->guide_item_id;
        $this->activities = $project->phases()->with('expectedEvidences')->get()
            ->flatMap(fn ($phase) => $phase->expectedEvidences->sortBy('id')->map(fn (ExpectedEvidence $e): array => [
                'id' => $e->id,
                'key' => 'e'.$e->id,
                'text' => (string) $e->description,
                'due_date' => (string) $e->due_date?->toDateString(),
                'formats' => $e->acceptedFormats(),
                'phase' => (string) $phase->order,
            ]))->values()->all();
    }

    private function blank(): array
    {
        return ['id' => null, 'key' => 'n'.bin2hex(random_bytes(5)), 'text' => '', 'due_date' => '', 'formats' => ['texto'], 'phase' => ''];
    }

    private function project(): ?Project
    {
        if ($this->uuid === null) {
            $this->authorize('create', Project::class);

            return null;
        }

        $project = Project::query()->where('uuid', $this->uuid)->firstOrFail();
        $this->authorize('update', $project);

        return $project;
    }

    public function updatedType(): void
    {
        if ($this->uuid === null && ! ProjectStructure::allows($this->type, $this->structure)) {
            $this->structure = ProjectStructure::default($this->type);
        }

        $this->guideId = '';
    }

    public function updatedCycleId(): void
    {
        $this->gradeId = $this->guideId = '';
    }

    public function addActivity(): void
    {
        if (count($this->activities) < CreateProjectWithActivitiesAction::MAX_ACTIVITIES) {
            $this->activities[] = $this->blank();
        }
    }

    public function removeActivity(string $key): void
    {
        if (count($this->activities) > 1) {
            $this->activities = array_values(array_filter($this->activities, fn (array $a): bool => $a['key'] !== $key));
            $this->resetValidation();
        }
    }

    /** Los archivos se van sumando, no se reemplazan. */
    public function updatedUploads(): void
    {
        $this->newFiles = array_values([...$this->newFiles, ...$this->uploads]);
        $this->uploads = [];
    }

    public function removeNewFile(int $index): void
    {
        unset($this->newFiles[$index]);
        $this->newFiles = array_values($this->newFiles);
        $this->resetValidation();
    }

    public function addLink(): void
    {
        $this->validate(['linkInput' => ['required', 'url:http,https', 'max:2000']], [], ['linkInput' => 'link']);
        $this->links[] = $this->linkInput;
        $this->linkInput = '';
    }

    public function removeLink(int $index): void
    {
        unset($this->links[$index]);
        $this->links = array_values($this->links);
    }

    public function removeMaterial(int $id): void
    {
        $this->removedMaterials[] = $id;
    }

    public function save(): void
    {
        $project = $this->project();
        $data = $this->only([
            'type', 'structure', 'title', 'fieldId', 'question', 'cycleId', 'gradeId', 'startsOn', 'closesOn',
            'rubricId', 'guideId', 'activities', 'cover', 'removeCover', 'newFiles', 'links', 'removedMaterials',
        ]);

        try {
            if ($project === null) {
                $this->created = app(CreateProjectWithActivitiesAction::class)->execute(auth()->user(), $data)->uuid;

                return;
            }

            app(UpdateProjectWithActivitiesAction::class)->execute(auth()->user(), $project, $data);
        } catch (ValidationException $e) {
            // El foco va al primer error.
            $this->dispatch('form-errors');

            throw $e;
        }

        session()->flash('project-notice', 'Cambios guardados.');
        $this->redirectRoute('portal.projects', navigate: true);
    }

    public function render()
    {
        $project = $this->uuid === null ? null : $this->project()->load('materials', 'phases.expectedEvidences.submissions');
        $evidences = $project?->phases->flatMap->expectedEvidences ?? collect();
        $cycle = $this->cycleId === '' ? null : Cycle::find($this->cycleId);
        $me = auth()->id();

        return view('livewire.project.project-form', [
            'project' => $project,
            'fields' => ThinkingField::query()->orderBy('order')->get(),
            'cycles' => Cycle::query()->orderBy('order')->get(),
            'grades' => $cycle === null ? collect() : SchoolGrade::query()->where('cycle_id', $cycle->id)->where('is_active', true)->orderBy('level')->get(),
            'guides' => ProjectGuides::options($this->type, $cycle),
            // Primero las propias; dentro, las del mismo tipo y ciclo.
            'rubrics' => Rubric::query()->when($project?->rubric_id, fn ($q, $id) => $q->withTrashed()->where(fn ($w) => $w->whereNull('deleted_at')->orWhere('id', $id)))
                ->orderBy('name')->get()
                ->sortBy(fn (Rubric $r) => [(int) ($r->created_by_user_id !== $me), (int) ($r->type !== $this->type), (int) ((string) $r->cycle_id !== $this->cycleId), $r->name]),
            'startedIds' => $evidences->filter(fn ($e) => $e->submissions->isNotEmpty())->pluck('id')->all(),
            'hasEvaluations' => $evidences->flatMap->submissions->contains(fn ($s) => $s->evaluations()->exists()),
            'createdProject' => $this->created === null ? null : Project::query()->where('uuid', $this->created)->with('schoolGrade')->first(),
        ]);
    }
}
