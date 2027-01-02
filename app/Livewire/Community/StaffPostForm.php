<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Modules\Community\Actions\CreateStaffPostAction;
use App\Modules\Community\Actions\StoreCommunityAttachmentsAction;
use App\Modules\Community\Actions\UpdateStaffPostAction;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostTypes;
use App\Modules\Shared\Support\SchoolClock;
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

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $cover = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $files = [];

    public string $link = '';

    /** @var array<int, string> */
    public array $removeIds = [];

    public function mount(?string $postUuid = null): void
    {
        $this->postUuid = $postUuid;
        $post = $this->authorizedPost();

        if ($post === null) {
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
        ];

        if ($post === null) {
            $saved = app(CreateStaffPostAction::class)->execute(auth()->user(), $data);
            $this->reset('title', 'message', 'meetingDate', 'meetingTime', 'place', 'meetingUrl', 'closesOn');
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
        ]);
    }
}
