<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Modules\Library\Actions\CreateLibraryItemAction;
use App\Modules\Library\Actions\UpdateLibraryItemAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryPalette;
use App\Modules\Library\Support\LibraryUploadRules;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventana de subir o editar un recurso. */
class LibraryItemForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?string $itemUuid = null;

    public string $type = 'documento';

    public string $title = '';

    public string $section = '';

    public string $performer = '';

    public string $lyrics = '';

    public string $description = '';

    public string $url = '';

    public bool $forTeachers = true;

    public bool $forStudents = true;

    public bool $forFamilies = false;

    /** Solo para mostrar el error de "¿Quiénes pueden verlo?". */
    #[Locked]
    public ?string $audience = null;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $upload = null;

    public function mount(?string $itemUuid = null, string $defaultType = 'documento'): void
    {
        $this->itemUuid = $itemUuid;

        if ($itemUuid === null) {
            Gate::authorize('create', LibraryItem::class);
            $this->type = array_key_exists($defaultType, LibraryPalette::TYPES) ? $defaultType : 'documento';

            return;
        }

        $item = $this->item();
        $this->type = $item->type;
        $this->title = $item->title;
        $this->section = $item->section;
        $this->performer = (string) $item->performer;
        $this->lyrics = (string) $item->lyrics;
        $this->description = (string) $item->description;
        $this->url = (string) $item->url;
        $this->forTeachers = $item->for_teachers;
        $this->forStudents = $item->for_students;
        $this->forFamilies = $item->for_families;
    }

    public function updatedType(): void
    {
        $this->upload = null;
        $this->resetValidation();
    }

    public function updatedUpload(): void
    {
        if ($this->upload !== null && trim($this->title) === '') {
            $this->title = Str::limit(pathinfo($this->upload->getClientOriginalName(), PATHINFO_FILENAME), 150, '');
        }
    }

    public function discardFile(): void
    {
        $this->upload = null;
    }

    public function save(): void
    {
        $item = $this->itemUuid === null ? null : $this->item();
        $item === null ? Gate::authorize('create', LibraryItem::class) : Gate::authorize('update', $item);

        if ($item !== null) {
            $this->type = $item->type;
        }

        $isStudent = auth()->user()->hasRole('student');
        $this->validateForm($item, $isStudent);

        $data = [
            'type' => $this->type,
            'title' => $this->title,
            'section' => $this->section,
            'performer' => $this->type === 'cancion' ? $this->performer : '',
            'lyrics' => $this->type === 'cancion' ? $this->lyrics : '',
            'description' => $this->description,
            'url' => LibraryUploadRules::usesFile($this->type) ? '' : $this->url,
            'for_teachers' => $this->forTeachers,
            'for_students' => $this->forStudents,
            'for_families' => $this->forFamilies,
        ];

        try {
            $saved = $item === null
                ? app(CreateLibraryItemAction::class)->execute(auth()->user(), $data, $this->upload)
                : app(UpdateLibraryItemAction::class)->execute(auth()->user(), $item, $data, $this->upload);
        } catch (ValidationException $e) {
            // La compresión informa bajo 'photo'; aquí el campo se llama 'upload'.
            throw ValidationException::withMessages(['upload' => $e->validator->errors()->first()]);
        }

        $this->dispatch('library-saved', uuid: $saved->uuid, message: match (true) {
            $saved->status === LibraryItem::IN_REVIEW => 'Lo enviamos a revisión.',
            $item === null => 'El recurso ya está en la biblioteca.',
            default => 'Guardamos los cambios.',
        });
    }

    private function item(): LibraryItem
    {
        $item = LibraryItem::where('uuid', $this->itemUuid)->firstOrFail();
        Gate::authorize('update', $item);

        return $item;
    }

    private function validateForm(?LibraryItem $item, bool $isStudent): void
    {
        $rules = [
            'type' => ['required', Rule::in(LibraryItem::TYPES)],
            'title' => ['required', 'string', 'max:150'],
            'performer' => ['nullable', 'string', 'max:150'],
            'lyrics' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if (! $isStudent && ! $item?->isOfficial()) {
            $rules['section'] = ['required', Rule::in(array_keys(LibraryPalette::SECTIONS))];
        }

        if (LibraryUploadRules::usesFile($this->type)) {
            if ($item === null || $this->upload !== null) {
                $rules['upload'] = ['required', ...LibraryUploadRules::file($this->type, $isStudent, (bool) $item?->isOfficial())];
            }
        } else {
            $rules['url'] = ['required', ...LibraryUploadRules::url($this->type)];
        }

        if (! $this->forTeachers && ! $this->forStudents && ! $this->forFamilies && $item?->section !== 'meta') {
            $rules['audience'] = ['required'];
        }

        $this->validate($rules, LibraryUploadRules::messages() + [
            'title.required' => 'Escribe el título.',
            'title.max' => 'El título puede tener máximo 150 caracteres.',
            'section.*' => 'Elige la sección.',
            'performer.max' => 'El nombre puede tener máximo 150 caracteres.',
            'lyrics.max' => 'La letra puede tener máximo 5000 caracteres.',
            'description.max' => 'La descripción puede tener máximo 1000 caracteres.',
            'audience.required' => 'Elige quiénes pueden verlo.',
        ]);
    }

    public function render()
    {
        $item = $this->itemUuid === null ? null : $this->item();
        $accept = ['documento' => '.pdf,.docx,.xlsx,.pptx', 'imagen' => '.jpg,.jpeg,.png,.webp', 'cancion' => '.mp3,.m4a'][$this->type] ?? '';

        return view('livewire.library.library-item-form', [
            'types' => LibraryPalette::TYPES,
            'sections' => LibraryPalette::SECTIONS,
            'accept' => $item?->isOfficial() ? '.pdf' : $accept,
            'item' => $item,
            'isStudent' => auth()->user()->hasRole('student'),
            'usesFile' => LibraryUploadRules::usesFile($this->type),
        ]);
    }
}
