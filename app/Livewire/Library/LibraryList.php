<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Livewire\Library\Concerns\EditsLibraryItems;
use App\Modules\Library\Actions\ListLibraryItemsAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryPalette;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** '/biblioteca/{categoria}'. */
class LibraryList extends Component
{
    use EditsLibraryItems;

    #[Locked]
    public string $type;

    #[Url]
    public string $q = '';

    #[Url(as: 'de')]
    public string $from = '';

    public int $perPage = ListLibraryItemsAction::PER_PAGE;

    public function mount(string $categoria): void
    {
        Gate::authorize('viewAny', LibraryItem::class);
        $this->type = LibraryPalette::typeForSlug($categoria) ?? abort(404);
    }

    public function setFrom(string $from): void
    {
        $this->from = array_key_exists($from, $this->filters()) ? $from : '';
        $this->perPage = ListLibraryItemsAction::PER_PAGE;
    }

    public function updatedQ(): void
    {
        $this->perPage = ListLibraryItemsAction::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += ListLibraryItemsAction::PER_PAGE;
    }

    private function filters(): array
    {
        $filters = ['' => 'Todos', 'institucion' => 'De la institución', 'docente' => 'De docentes', 'estudiante' => 'De estudiantes', 'mios' => 'Mis recursos'];

        if (Gate::denies('create', LibraryItem::class)) {
            unset($filters['mios']);
        }

        return $filters;
    }

    public function render()
    {
        Gate::authorize('viewAny', LibraryItem::class);
        $search = mb_strlen(trim($this->q)) >= 2 ? trim($this->q) : '';

        return view('livewire.library.library-list', [
            'info' => LibraryPalette::TYPES[$this->type],
            'filterOptions' => $this->filters(),
            'items' => app(ListLibraryItemsAction::class)->execute(auth()->user(), ['type' => $this->type, 'from' => $this->from, 'q' => $search], $this->perPage),
            'search' => $search,
            'toDelete' => $this->itemToDelete(),
            'official' => $this->official,
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
