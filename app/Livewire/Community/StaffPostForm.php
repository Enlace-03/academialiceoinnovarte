<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Modules\Community\Actions\CreateStaffPostAction;
use App\Modules\Community\Actions\StoreCommunityAttachmentsAction;
use App\Modules\Community\Actions\UpdateStaffPostAction;
use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostAudience;
use App\Modules\Community\Support\StaffPostTypes;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Publicar en la lista de Foros (sin uuid) o editar en una ventana (con uuid). */
class StaffPostForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?string $postUuid = null;

    public string $type = 'publicacion';

    public string $title = '';

    public string $message = '';

    public string $meetingDate = '';

    public string $meetingTime = '';

    public string $place = '';

    public string $meetingUrl = '';

    public string $closesOn = '';

    public string $audience = 'teachers';

    /** @var array<int, string> */
    public array $teacherIds = [];

    /** @var array<int, string> */
    public array $studentIds = [];

    /** @var array<int, string> */
    public array $gradeIds = [];

    public string $personSearch = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $cover = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $files = [];

    public string $link = '';

    /** @var array<int, string> */
    public array $removeIds = [];

    /** Publicar dentro de una ventana (desde el chat). */
    #[Locked]
    public bool $windowed = false;

    /** @param  array<int, int>  $targets  personas ya elegidas, según la audiencia */
    public function mount(?string $postUuid = null, bool $windowed = false, ?string $preType = null, ?string $preAudience = null, array $targets = []): void
    {
        $this->postUuid = $postUuid;
        $this->windowed = $windowed;
        $post = $this->authorizedPost();

        if ($post === null) {
            $this->type = $preType ?? $this->type;
            $this->audience = $preAudience ?? $this->audience;
            $targets = array_map('strval', $targets);

            match ($this->audience) {
                'some_teachers' => $this->teacherIds = $targets,
                'student_families' => $this->studentIds = $targets,
                default => null,
            };

            return;
        }

        $this->type = $post->type;
        $this->title = $post->title;
        $this->message = $post->message;
        $this->meetingDate = (string) $post->meeting_date?->toDateString();
        $this->meetingTime = substr((string) $post->meeting_time, 0, 5);
        $this->place = (string) $post->place;
        $this->meetingUrl = (string) $post->meeting_url;
        $this->closesOn = $post->closes_on->toDateString();
        $this->audience = $post->audience;

        $targets = array_map('strval', StaffPostAudience::targetIds($post));

        match ($post->audience) {
            'some_teachers' => $this->teacherIds = $targets,
            'student_families' => $this->studentIds = $targets,
            'grade_families' => $this->gradeIds = $targets,
            default => null,
        };
    }

    public function toggleCycle(int $cycleId): void
    {
        $ids = SchoolGrade::where('cycle_id', $cycleId)->where('is_active', true)->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->gradeIds = array_diff($ids, $this->gradeIds) === []
            ? array_values(array_diff($this->gradeIds, $ids))
            : array_values(array_unique([...$this->gradeIds, ...$ids]));
    }

    private function authorizedPost(): ?StaffPost
    {
        if ($this->postUuid === null) {
            Gate::authorize('create', StaffPost::class);

            return null;
        }

        $post = StaffPost::where('uuid', $this->postUuid)->firstOrFail();
        Gate::authorize('update', $post);

        return $post;
    }

    public function save(): void
    {
        $post = $this->authorizedPost();
        $this->resetErrorBag();

        $data = [
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'meeting_date' => $this->meetingDate,
            'meeting_time' => $this->meetingTime,
            'place' => $this->place,
            'meeting_url' => $this->meetingUrl,
            'closes_on' => $this->closesOn,
            'audience' => $this->audience,
            'teacher_ids' => $this->teacherIds,
            'student_ids' => $this->studentIds,
            'grade_ids' => $this->gradeIds,
        ];

        if ($post === null) {
            $saved = app(CreateStaffPostAction::class)->execute(auth()->user(), $data);
            $this->reset('title', 'message', 'meetingDate', 'meetingTime', 'place', 'meetingUrl', 'closesOn', 'audience', 'teacherIds', 'studentIds', 'gradeIds', 'personSearch');
            $this->dispatch('staff-post-saved', uuid: $saved->uuid);

            return;
        }

        $this->validate([
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.StoreCommunityAttachmentsAction::MAX_PHOTO_KB],
            'files' => ['array', 'max:4'],
        ], ['cover.*' => 'La portada debe ser JPG, PNG o WebP de máximo 8 MB.', 'files.max' => 'Máximo 4 archivos.']);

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

        $remove = array_map('intval', $this->removeIds);

        // Una portada nueva reemplaza a la anterior.
        if ($this->cover !== null) {
            $remove = array_merge($remove, $post->attachments()->where('type', 'cover')->pluck('id')->all());
        }

        app(UpdateStaffPostAction::class)->execute(auth()->user(), $post, $data, $items, $remove);
        $this->dispatch('staff-post-updated');
    }

    public function render()
    {
        $post = $this->authorizedPost();

        return view('livewire.community.staff-post-form', [
            'post' => $post,
            'today' => SchoolClock::today()->toDateString(),
            'types' => StaffPostTypes::ALL,
            'attachments' => $post?->attachments ?? collect(),
            'audiences' => StaffPostAudience::OPTIONS,
            'people' => $this->people(),
            'cycles' => $this->audience === 'grade_families'
                ? Cycle::with(['schoolGrades' => fn ($q) => $q->where('is_active', true)->orderBy('level')])->orderBy('order')->get()
                : collect(),
            'familyEmails' => $this->familyEmails(),
        ]);
    }

    /** Docentes o estudiantes para marcar: los ya marcados y los que coinciden con la búsqueda. */
    private function people(): Collection
    {
        [$role, $selected] = match ($this->audience) {
            'some_teachers' => ['teacher', $this->teacherIds],
            'student_families' => ['student', $this->studentIds],
            default => [null, []],
        };

        if ($role === null) {
            return collect();
        }

        $search = trim($this->personSearch);
        $query = fn () => User::role($role)->where('is_active', true)->with('schoolGrade:id,name')->orderBy('name');

        return $query()->whereKey($selected)->get()->concat(
            $query()->whereKeyNot($selected)
                ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->limit(8)
                ->get()
        );
    }

    /** A cuántos acudientes les llegará correo, antes de publicar. */
    private function familyEmails(): ?int
    {
        if (! StaffPostAudience::reachesFamilies($this->audience)) {
            return null;
        }

        $targets = match ($this->audience) {
            'student_families' => $this->studentIds,
            'grade_families' => $this->gradeIds,
            default => [],
        };

        return StaffPostAudience::users($this->audience, array_map('intval', $targets))
            ->whereHas('roles', fn ($q) => $q->where('name', 'parent'))
            ->count();
    }
}
