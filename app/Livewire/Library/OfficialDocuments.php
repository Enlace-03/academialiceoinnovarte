<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Livewire\Library\Concerns\EditsLibraryItems;
use App\Modules\Library\Actions\ResolveOfficialDocumentsAction;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** '/documentos/{institucionales|pedagogicos}'. */
class OfficialDocuments extends Component
{
    use EditsLibraryItems;

    #[Locked]
    public string $section;

    public function mount(string $seccion): void
    {
        Gate::authorize('viewAny', LibraryItem::class);
        $this->section = ['institucionales' => 'institucional', 'pedagogicos' => 'pedagogico'][$seccion] ?? abort(404);
    }

    public function render()
    {
        Gate::authorize('viewAny', LibraryItem::class);

        return view('livewire.library.official-documents', [
            'entries' => app(ResolveOfficialDocumentsAction::class)->execute(auth()->user())[$this->section],
            'toDelete' => $this->itemToDelete(),
            'official' => $this->official,
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
