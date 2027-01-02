<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Livewire\Library\Concerns\EditsLibraryItems;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** '/sistema-de-evaluacion': el PDF del espacio 'sie', el mismo de la biblioteca. */
class EvaluationSystem extends Component
{
    use EditsLibraryItems;

    public function mount(): void
    {
        Gate::authorize('manageOfficial', LibraryItem::class);
    }

    protected function afterDelete(): void
    {
        $this->notice = 'El documento se eliminó.';
    }

    public function render()
    {
        Gate::authorize('manageOfficial', LibraryItem::class);

        return view('livewire.library.evaluation-system', [
            'item' => LibraryItem::where('slot', 'sie')->first(),
            'toDelete' => $this->itemToDelete(),
            'official' => $this->official,
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
