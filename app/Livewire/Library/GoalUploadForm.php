<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\InstitutionSetting;
use App\Modules\Library\Actions\SaveOfficialDocumentAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibrarySlots;
use App\Modules\Library\Support\LibraryUploadRules;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventana "Subir PDF" de las metas de aprendizaje. */
class GoalUploadForm extends Component
{
    use WithFileUploads;

    public string $topic = '';

    /** Orden del ciclo, o 'todos'. */
    public string $cycle = 'todos';

    public string $year = '';

    public string $description = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $upload = null;

    public function mount(): void
    {
        Gate::authorize('manageOfficial', LibraryItem::class);
        $this->year = (string) $this->currentYear();
    }

    public function discardFile(): void
    {
        $this->upload = null;
    }

    public function save(): void
    {
        Gate::authorize('manageOfficial', LibraryItem::class);

        $this->validate([
            'topic' => ['required', Rule::in(array_keys(config('library.topics')))],
            'cycle' => ['required', Rule::in([...Cycle::pluck('order')->map(fn ($o) => (string) $o)->all(), 'todos'])],
            'year' => ['required', Rule::in(array_map('strval', $this->years()))],
            'description' => ['nullable', 'string', 'max:300'],
            'upload' => ['required', ...LibraryUploadRules::file('documento', false, true)],
        ], LibraryUploadRules::messages() + [
            'topic.*' => 'Elige el campo de pensamiento.',
            'cycle.*' => 'Elige el ciclo.',
            'year.*' => 'Elige el año.',
            'description.max' => 'La descripción puede tener máximo 300 caracteres.',
        ]);

        app(SaveOfficialDocumentAction::class)->execute(auth()->user(), $this->slot(), [
            'topic' => $this->topic,
            'cycle_id' => $this->cycle === 'todos' ? null : Cycle::where('order', $this->cycle)->value('id'),
            'school_year' => (int) $this->year,
            'description' => $this->description,
        ], $this->upload);

        $this->dispatch('goal-saved', message: 'La meta ya está disponible.');
    }

    private function slot(): string
    {
        return LibrarySlots::meta($this->topic, $this->cycle === 'todos' ? null : (int) $this->cycle, (int) $this->year);
    }

    private function currentYear(): int
    {
        return (int) InstitutionSetting::get('current_academic_year', config('school.current_academic_year', now()->year));
    }

    private function years(): array
    {
        $current = $this->currentYear();

        return [$current - 1, $current, $current + 1];
    }

    public function render()
    {
        return view('livewire.library.goal-upload-form', [
            'topics' => config('library.topics'),
            'cycles' => Cycle::orderBy('order')->get(),
            'years' => $this->years(),
            'exists' => $this->topic !== '' && LibraryItem::where('slot', $this->slot())->exists(),
        ]);
    }
}
