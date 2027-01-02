<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Modules\Community\Actions\CreateForumThreadAction;
use App\Modules\Community\Actions\StoreCommunityAttachmentsAction;
use App\Modules\Community\Actions\UpdateForumThreadAction;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\ForumKinds;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Project;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventana para crear o editar un foro o una mesa. */
class ForumThreadForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?string $threadUuid = null;

    #[Locked]
    public bool $table = false;

    public string $category = '';

    public string $title = '';

    public string $description = '';

    public string $closesOn = '';

    /** 'grade', 'cycle' o 'all'. */
    public string $audience = 'grade';

    public string $gradeId = '';

    public string $cycleId = '';

    public string $projectId = '';

    public string $phaseId = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $cover = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $files = [];

    public string $link = '';

    /** @var array<int, string> */
    public array $removeIds = [];

    public function mount(?string $threadUuid = null, bool $table = false): void
    {
        $this->threadUuid = $threadUuid;
        $this->table = $table;
        $this->audience = $table ? 'all' : 'grade';
        $thread = $this->authorizedThread();

        if ($thread === null) {
            return;
        }

        $this->table = $thread->isTable();
        $this->category = $thread->kind === ForumKinds::PROJECT ? ForumKinds::PROJECT : (string) $thread->category;
        $this->title = $thread->title;
        $this->description = (string) $thread->description;
        $this->closesOn = (string) $thread->closes_on?->toDateString();
        $this->gradeId = (string) $thread->school_grade_id;
        $this->cycleId = (string) $thread->cycle_id;
        $this->audience = $thread->school_grade_id ? 'grade' : ($thread->cycle_id ? 'cycle' : 'all');
        $this->projectId = (string) $thread->project_id;
        $this->phaseId = (string) $thread->phase_id;
    }

    private function authorizedThread(): ?ForumThread
    {
        if ($this->threadUuid === null) {
            Gate::authorize('create', [ForumThread::class, null]);

            return null;
        }

        $thread = ForumThread::where('uuid', $this->threadUuid)->firstOrFail();
        Gate::authorize('update', $thread);

        return $thread;
    }

    public function updatedProjectId(): void
    {
        $this->phaseId = '';
    }

    public function save(): void
    {
        $thread = $this->authorizedThread();
        $isProject = ! $this->table && $this->category === ForumKinds::PROJECT;
        $categories = array_keys($this->table ? ForumKinds::TABLE_CATEGORIES : ForumKinds::FORUM_CATEGORIES);

        if (! $this->table) {
            $categories[] = ForumKinds::PROJECT;
        }

        $this->validate([
            'category' => ['required', 'in:'.implode(',', $categories)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'closesOn' => ['required', 'date_format:Y-m-d'],
            'audience' => ['required', 'in:grade,cycle,all'],
            'gradeId' => [! $isProject && $this->audience === 'grade' ? 'required' : 'nullable', 'exists:school_grades,id'],
            'cycleId' => [! $isProject && $this->audience === 'cycle' ? 'required' : 'nullable', 'exists:cycles,id'],
            'projectId' => [$isProject && $thread === null ? 'required' : 'nullable'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.StoreCommunityAttachmentsAction::MAX_PHOTO_KB],
            'files' => ['array', 'max:4'],
            'link' => ['nullable', 'url:http,https', 'max:2000'],
        ], [
            'category.*' => 'Elige el tipo.',
            'title.required' => 'Escribe el nombre.',
            'description.required' => 'Escribe la descripción.',
            'closesOn.*' => 'Elige la fecha de cierre.',
            'gradeId.*' => 'Elige el grado.',
            'cycleId.*' => 'Elige el ciclo.',
            'projectId.required' => 'Elige el proyecto.',
            'cover.*' => 'La portada debe ser JPG, PNG o WebP de máximo 8 MB.',
            'files.max' => 'Máximo 4 archivos.',
            'link.*' => 'Pega un enlace que empiece por http o https.',
        ]);

        $project = null;

        if ($isProject && $thread === null) {
            $project = Project::query()->editableBy(auth()->user())->whereKey((int) $this->projectId)->first();

            if ($project === null) {
                throw ValidationException::withMessages(['projectId' => 'Elige uno de tus proyectos.']);
            }
        }

        $items = [];

        if ($this->cover !== null) {
            $items[] = ['type' => 'cover', 'file' => $this->cover];
        }

        foreach ($this->files as $file) {
            $items[] = ['type' => str_starts_with((string) $file->getMimeType(), 'image/') ? 'photo' : 'document', 'file' => $file];
        }

        if (trim($this->link) !== '') {
            $items[] = ['type' => 'link', 'url' => trim($this->link)];
        }

        $data = [
            'kind' => $this->table ? ForumKinds::TABLE : ForumKinds::OPEN,
            'category' => $isProject ? null : $this->category,
            'title' => $this->title,
            'description' => trim($this->description),
            'closes_on' => $this->closesOn,
            'cycle_id' => ! $isProject && $this->audience === 'cycle' ? (int) $this->cycleId : null,
            'school_grade_id' => ! $isProject && $this->audience === 'grade' ? (int) $this->gradeId : null,
            'phase_id' => $this->phaseId !== '' ? (int) $this->phaseId : null,
        ];

        if ($thread === null) {
            $saved = app(CreateForumThreadAction::class)->execute(auth()->user(), $data, $project, $items);
            $this->redirectRoute($saved->isTable() ? 'portal.tables.show' : 'portal.forums.show', $saved, navigate: true);

            return;
        }

        app(UpdateForumThreadAction::class)->execute(auth()->user(), $thread, $data, $items, array_map('intval', $this->removeIds));
        $this->dispatch('thread-saved');
    }

    public function render()
    {
        $thread = $this->authorizedThread();

        return view('livewire.community.forum-thread-form', [
            'thread' => $thread,
            'today' => SchoolClock::today()->toDateString(),
            'maxDate' => $this->table ? SchoolClock::today()->addDays(ForumKinds::MAX_TABLE_DAYS)->toDateString() : null,
            'categories' => $this->table ? ForumKinds::TABLE_CATEGORIES : ($thread?->kind === ForumKinds::PROJECT
                ? [ForumKinds::PROJECT => ['label' => 'Del proyecto']]
                : ($thread === null ? [ForumKinds::PROJECT => ['label' => 'Del proyecto']] : []) + ForumKinds::FORUM_CATEGORIES),
            'grades' => SchoolGrade::where('is_active', true)->orderBy('level')->get(),
            'cycles' => Cycle::orderBy('order')->get(),
            'projects' => $thread === null && $this->category === ForumKinds::PROJECT
                ? Project::query()->editableBy(auth()->user())->orderByDesc('id')->get(['id', 'title'])
                : collect(),
            'phases' => $this->projectId !== '' && $thread === null
                ? Project::query()->editableBy(auth()->user())->find((int) $this->projectId)?->phases()->get(['id', 'name']) ?? collect()
                : collect(),
            'attachments' => $thread?->attachments ?? collect(),
        ]);
    }
}
