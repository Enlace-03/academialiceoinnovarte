<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Livewire\Library\Concerns\EditsLibraryItems;
use App\Modules\Library\Actions\ListLibraryItemsAction;
use App\Modules\Library\Actions\ResolveOfficialDocumentsAction;
use App\Modules\Library\Actions\ResolveVisibleResourceSectionsAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryPalette;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

/** '/biblioteca'. */
class LibraryHome extends Component
{
    use EditsLibraryItems;

    #[Url]
    public string $q = '';

    public int $perPage = ListLibraryItemsAction::PER_PAGE;

    public function mount(): void
    {
        Gate::authorize('viewAny', LibraryItem::class);
    }

    public function updatedQ(): void
    {
        $this->perPage = ListLibraryItemsAction::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += ListLibraryItemsAction::PER_PAGE;
    }

    public function render()
    {
        Gate::authorize('viewAny', LibraryItem::class);
        $search = mb_strlen(trim($this->q)) >= 2 ? trim($this->q) : '';

        return view('livewire.library.library-home', [
            'types' => LibraryPalette::TYPES,
            'search' => $search,
            'results' => $search === '' ? null : app(ListLibraryItemsAction::class)->execute(auth()->user(), ['q' => $search], $this->perPage),
            'toDelete' => $this->itemToDelete(),
            'official' => $this->official,
            'documents' => app(ResolveOfficialDocumentsAction::class)->execute(auth()->user()),
            'resources' => app(ResolveVisibleResourceSectionsAction::class)->execute(auth()->user()),
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
