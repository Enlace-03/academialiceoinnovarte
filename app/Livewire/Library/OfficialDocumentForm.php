<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Modules\Library\Actions\SaveOfficialDocumentAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryUploadRules;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventana para subir o reemplazar un PDF oficial. */
class OfficialDocumentForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?string $slotKey = null;

    #[Locked]
    public string $section = 'institucional';

    #[Locked]
    public ?string $replaceUuid = null;

    public string $title = '';

    public string $description = '';

    public bool $forTeachers = true;

    public bool $forStudents = false;

    public bool $forFamilies = false;

    #[Locked]
    public ?string $audience = null;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $upload = null;

    public function mount(?string $slotKey = null, ?string $section = null, ?string $replaceUuid = null): void
    {
        Gate::authorize('manageOfficial', LibraryItem::class);

        $this->slotKey = $slotKey;
        $this->section = $section ?? 'institucional';
        $this->replaceUuid = $replaceUuid;

        if (($item = $this->replaced()) === null) {
            $this->title = (string) config("library.slots.{$slotKey}.title", '');
            ['for_teachers' => $this->forTeachers, 'for_students' => $this->forStudents, 'for_families' => $this->forFamilies]
                = \App\Modules\Library\Support\LibrarySlots::defaultAudience($this->section);

            return;
        }

        $this->title = $item->title;
        $this->forTeachers = $item->for_teachers;
        $this->forStudents = $item->for_students;
        $this->forFamilies = $item->for_families;
    }

    public function discardFile(): void
    {
        $this->upload = null;
    }

    public function save(): void
    {
        Gate::authorize('manageOfficial', LibraryItem::class);
        $item = $this->replaced();

        $rules = ['upload' => ['required', ...LibraryUploadRules::file('documento', false, true)]];

        if ($item === null) {
            // El título de un espacio fijo no cambia.
            if ($this->slotKey !== null && config("library.slots.{$this->slotKey}.title") !== null) {
                $this->title = config("library.slots.{$this->slotKey}.title");
            }

            $rules['title'] = ['required', 'string', 'max:150'];
            $rules['description'] = ['nullable', 'string', 'max:1000'];

            if (! $this->forTeachers && ! $this->forStudents && ! $this->forFamilies) {
                $rules['audience'] = ['required'];
            }
        }

        $this->validate($rules, LibraryUploadRules::messages() + [
            'title.required' => 'Escribe el título.',
            'title.max' => 'El título puede tener máximo 150 caracteres.',
            'description.max' => 'La descripción puede tener máximo 1000 caracteres.',
            'audience.required' => 'Elige quiénes pueden verlo.',
        ]);

        $slot = $this->slotKey;
        $data = [];

        if ($item === null) {
            // Si el título escrito es el de un espacio vacío de la sección, lo ocupa.
            $slot ??= $this->emptySlots()->search(fn (string $name) => mb_strtolower($name) === mb_strtolower(trim($this->title))) ?: null;
            $data = [
                'title' => $this->title, 'description' => $this->description, 'section' => $this->section,
                'for_teachers' => $this->forTeachers, 'for_students' => $this->forStudents, 'for_families' => $this->forFamilies,
            ];
        }

        $saved = app(SaveOfficialDocumentAction::class)->execute(auth()->user(), $slot, $data, $this->upload, $item);

        $this->dispatch('library-saved', uuid: $saved->uuid, message: $item === null ? 'El documento ya está disponible.' : 'Reemplazamos el PDF.');
    }

    private function replaced(): ?LibraryItem
    {
        if ($this->replaceUuid === null) {
            return null;
        }

        $item = LibraryItem::where('uuid', $this->replaceUuid)->firstOrFail();
        abort_unless($item->isOfficial(), 404);

        return $item;
    }

    private function emptySlots(): \Illuminate\Support\Collection
    {
        $taken = LibraryItem::whereNotNull('slot')->pluck('slot')->all();

        return collect(config('library.slots'))
            ->filter(fn (array $info, string $slot) => $info['section'] === $this->section && ! in_array($slot, $taken, true))
            ->map(fn (array $info) => $info['title']);
    }

    public function render()
    {
        return view('livewire.library.official-document-form', [
            'item' => $this->replaced(),
            'suggestions' => $this->slotKey === null && $this->replaceUuid === null ? $this->emptySlots() : collect(),
        ]);
    }
}
