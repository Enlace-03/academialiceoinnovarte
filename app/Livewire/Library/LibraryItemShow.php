<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Livewire\Library\Concerns\EditsLibraryItems;
use App\Modules\Library\Actions\ResolveLibraryNeighborsAction;
use App\Modules\Library\Actions\ReviewLibraryItemAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryPalette;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** '/biblioteca/recurso/{uuid}'. */
class LibraryItemShow extends Component
{
    use EditsLibraryItems;

    #[Locked]
    public string $uuid;

    /** Versión que está en pantalla: solo se aprueba lo que se vio. */
    #[Locked]
    public string $seen = '';

    public bool $rejecting = false;

    public string $note = '';

    public function mount(string $item): void
    {
        Gate::authorize('viewAny', LibraryItem::class);
        // Las metas son solo de directivos y docentes.
        abort_if(request()->routeIs('portal.goals.show') && ! auth()->user()->checkPermissionTo('library.upload'), 403);
        $this->uuid = $this->findItem($item)->uuid;
        $this->notice = session('library-notice');
    }

    public function approve(): void
    {
        $this->review(true);
    }

    public function reject(): void
    {
        $this->validate(['note' => ['required', 'string', 'max:300']], [
            'note.required' => 'Cuenta qué debe cambiar.',
            'note.max' => 'Máximo 300 caracteres.',
        ]);

        $this->review(false);
    }

    private function review(bool $approved): void
    {
        $item = LibraryItem::where('uuid', $this->uuid)->firstOrFail();
        // Quien revisa tarde recibe el aviso de la Action, no un 403.
        Gate::authorize('view', $item);
        abort_unless(auth()->user()->checkPermissionTo('library.review'), 403);

        app(ReviewLibraryItemAction::class)->execute(auth()->user(), $item, $approved, $this->note, $this->seen);

        session()->flash('library-notice', $approved ? 'Lo aprobaste y ya está publicado.' : 'Le avisamos al estudiante qué debe cambiar.');

        $next = LibraryItem::where('status', LibraryItem::IN_REVIEW)->oldest()->oldest('id')->value('uuid');
        $this->redirect($next === null ? route('portal.library.review') : route('portal.library.show', $next), navigate: true);
    }

    protected function afterDelete(): void
    {
        $item = LibraryItem::withTrashed()->where('uuid', $this->uuid)->firstOrFail();
        session()->flash('library-notice', 'El recurso se eliminó.');
        $this->redirect(match (true) {
            $item->section === 'meta' => route('portal.goals'),
            $item->isOfficial() => route('portal.library'),
            default => route('portal.library.list', LibraryPalette::TYPES[$item->type]['slug']),
        }, navigate: true);
    }

    public function render()
    {
        $item = LibraryItem::withTrashed()->with('createdBy.schoolGrade', 'cycle')->where('uuid', $this->uuid)->firstOrFail();

        // Después de eliminar, este render solo acompaña a la redirección.
        if ($item->trashed()) {
            return '<div></div>';
        }

        Gate::authorize('view', $item);
        $this->seen = $item->contentVersion();

        return view('livewire.library.library-item-show', [
            'item' => $item,
            'info' => LibraryPalette::TYPES[$item->type],
            'neighbors' => app(ResolveLibraryNeighborsAction::class)->execute(auth()->user(), $item),
            'toDelete' => $this->itemToDelete(),
            'official' => $this->official,
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
