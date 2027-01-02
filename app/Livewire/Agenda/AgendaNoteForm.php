<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Models\User;
use App\Modules\Assessment\Actions\SendAgendaNoteAction;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Assessment\Support\AgendaNoteTypes;
use App\Modules\Community\Actions\StoreCommunityAttachmentsAction;
use App\Modules\Community\Support\ContactDirectory;
use App\Modules\Institution\Models\SchoolGrade;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventanas "Nueva nota en la agenda" y "Tu nota fue enviada". */
class AgendaNoteForm extends Component
{
    use WithFileUploads;

    public bool $open = false;

    public bool $discarding = false;

    public string $grade = '';

    public string $student = '';

    public string $type = 'felicitacion';

    public string $content = '';

    public string $recommendations = '';

    public array $uploads = [];

    public string $link = '';

    public ?string $sentUuid = null;

    /** $para: uuid de un estudiante ya elegido (botón "Nueva nota" de su perfil). */
    public function mount(string $para = ''): void
    {
        if ($para === '') {
            return;
        }

        $student = User::query()->where('uuid', $para)->first();

        if ($student !== null && auth()->user()->can('send', [Observation::class, $student])) {
            $this->open = true;
            $this->grade = (string) $student->school_grade_id;
            $this->student = $student->uuid;
        }
    }

    #[On('new-agenda-note')]
    public function show(): void
    {
        $this->authorize('create', Observation::class);
        $this->reset();
        $this->resetErrorBag();
        $this->open = true;
    }

    public function updatedGrade(): void
    {
        $this->student = '';
    }

    public function discardUpload(int $index): void
    {
        unset($this->uploads[$index]);
        $this->uploads = array_values($this->uploads);
    }

    /** Como una nota enviada no se edita, salir con algo escrito pide confirmación. */
    public function askClose(): void
    {
        if ($this->content !== '' || $this->recommendations !== '' || $this->link !== '' || $this->uploads !== []) {
            $this->discarding = true;

            return;
        }

        $this->close();
    }

    public function keepWriting(): void
    {
        $this->discarding = false;
    }

    public function close(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function send(): void
    {
        $this->authorize('create', Observation::class);
        $this->validate([
            'student' => ['required'],
            'uploads' => ['array', 'max:'.SendAgendaNoteAction::MAX_FILES],
            'uploads.*' => ['file', 'max:'.StoreCommunityAttachmentsAction::MAX_DOCUMENT_KB],
        ], [
            'student.required' => 'Elige el estudiante.',
            'uploads.max' => 'Máximo 4 adjuntos.',
            'uploads.*.max' => 'Cada archivo puede pesar máximo 10 MB.',
        ]);

        $student = User::query()->where('uuid', $this->student)->firstOrFail();

        $note = app(SendAgendaNoteAction::class)->execute(auth()->user(), $student, [
            'type' => $this->type,
            'content' => $this->content,
            'recommendations' => $this->recommendations,
            'files' => $this->uploads,
            'link' => $this->link,
        ]);

        $this->reset();
        $this->open = true;
        $this->sentUuid = $note->uuid;
        $this->dispatch('agenda-updated');
    }

    public function viewSent(): void
    {
        $uuid = $this->sentUuid;
        $this->close();
        $this->dispatch('agenda-open', uuid: $uuid);
    }

    private function students(): Builder
    {
        $user = auth()->user();

        return $user->hasPermissionTo('observations.write.all')
            ? User::query()->role('student')->where('users.is_active', true)
            : app(ContactDirectory::class)->contacts($user, 'students');
    }

    public function render()
    {
        if (! $this->open) {
            return view('livewire.agenda.agenda-note-form');
        }

        $sent = $this->sentUuid === null ? null
            : Observation::query()->with(['student.guardians', 'schoolGrade'])->where('uuid', $this->sentUuid)->first();

        $gradeIds = $this->students()->whereNotNull('users.school_grade_id')->pluck('users.school_grade_id')->unique();
        $chosen = $this->student === '' ? null : (clone $this->students())->where('users.uuid', $this->student)->with('guardians')->first();

        return view('livewire.agenda.agenda-note-form', [
            'sent' => $sent,
            'types' => AgendaNoteTypes::ALL,
            'grades' => SchoolGrade::query()->whereKey($gradeIds)->orderBy('level')->pluck('name', 'id'),
            'people' => ctype_digit($this->grade)
                ? $this->students()->where('users.school_grade_id', (int) $this->grade)->orderBy('users.name')->pluck('users.name', 'users.uuid')
                : collect(),
            'noGuardian' => $chosen !== null && $chosen->guardians->where('is_active', true)->isEmpty(),
        ]);
    }
}
