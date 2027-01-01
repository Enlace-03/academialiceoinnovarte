<?php

declare(strict_types=1);

namespace App\Livewire\Library\Concerns;

use App\Modules\Library\Actions\DeleteLibraryItemAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibrarySlots;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Ventanas de subir/editar y eliminar de las pantallas de la biblioteca.
 * Cada acción vuelve a comprobar LibraryItemPolicy.
 */
trait EditsLibraryItems
{
    /** 'new' o el uuid del recurso que se edita. */
    #[Locked]
    public ?string $editing = null;

    #[Locked]
    public ?string $deleting = null;

    public ?string $notice = null;

    /** Ventana de PDF oficial: ['slot' => ?string, 'section' => ?string, 'replace' => ?uuid]. */
    #[Locked]
    public ?array $official = null;

    public function uploadOfficial(?string $slot = null, ?string $section = null): void
    {
        Gate::authorize('manageOfficial', LibraryItem::class);

        $section = $slot !== null ? LibrarySlots::sectionOf($slot) : $section;
        abort_unless($section !== null, 404);

        $this->closeLibraryWindows();
        $this->official = ['slot' => $slot, 'section' => $section, 'replace' => null];
    }

    public function replace(string $uuid): void
    {
        $item = $this->findItem($uuid);
        Gate::authorize('update', $item);
        abort_unless($item->isOfficial(), 404);

        $this->closeLibraryWindows();
        $this->official = ['slot' => $item->slot, 'section' => $item->section, 'replace' => $item->uuid];
    }

    public function create(): void
    {
        Gate::authorize('create', LibraryItem::class);

        $this->closeLibraryWindows();
        $this->editing = 'new';
    }

    public function edit(string $uuid): void
    {
        $item = $this->findItem($uuid);
        Gate::authorize('update', $item);

        $this->closeLibraryWindows();
        $this->editing = $item->uuid;
    }

    public function askDelete(string $uuid): void
    {
        $item = $this->findItem($uuid);
        Gate::authorize('delete', $item);

        $this->closeLibraryWindows();
        $this->deleting = $item->uuid;
    }

    public function cancelDelete(): void
    {
        $this->deleting = null;
    }

    public function closeForm(): void
    {
        $this->editing = null;
        $this->official = null;
    }

    public function delete(): void
    {
        if ($this->deleting === null) {
            return;
        }

        $item = $this->findItem($this->deleting);
        Gate::authorize('delete', $item);
        app(DeleteLibraryItemAction::class)->execute(auth()->user(), $item);

        $this->deleting = null;
        $this->afterDelete();
    }

    #[On('library-saved')]
    public function onSaved(string $uuid, string $message): void
    {
        $this->closeLibraryWindows();
        $this->notice = $message;
    }

    protected function afterDelete(): void
    {
        $this->notice = 'El recurso se eliminó.';
    }

    protected function closeLibraryWindows(): void
    {
        $this->editing = null;
        $this->deleting = null;
        $this->official = null;
        $this->notice = null;
    }

    /** Lo eliminado o lo que no se puede ver responde igual: no existe. */
    protected function findItem(string $uuid): LibraryItem
    {
        $item = LibraryItem::where('uuid', $uuid)->first();
        abort_if($item === null || Gate::denies('view', $item), 404);

        return $item;
    }

    protected function itemToDelete(): ?LibraryItem
    {
        return $this->deleting === null ? null : LibraryItem::where('uuid', $this->deleting)->first();
    }
}
