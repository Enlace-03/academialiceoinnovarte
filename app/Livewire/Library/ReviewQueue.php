<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryPalette;
use Livewire\Component;

/** '/biblioteca/por-revisar': lo que subieron los estudiantes, del más antiguo al más nuevo. */
class ReviewQueue extends Component
{
    public function mount(): void
    {
        $this->authorizeReview();
    }

    private function authorizeReview(): void
    {
        abort_unless(auth()->user()->checkPermissionTo('library.review'), 403);
    }

    public function render()
    {
        $this->authorizeReview();

        return view('livewire.library.review-queue', [
            'types' => LibraryPalette::TYPES,
            'items' => LibraryItem::with('createdBy.schoolGrade')->where('status', LibraryItem::IN_REVIEW)->oldest()->oldest('id')->get(),
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
