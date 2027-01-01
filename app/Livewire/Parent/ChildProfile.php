<?php

declare(strict_types=1);

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\SelectsChild;
use App\Models\User;
use App\Modules\Identity\Actions\RemoveStudentPhotoAction;
use App\Modules\Identity\Actions\UploadStudentPhotoAction;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Perfil del estudiante. Todo es de solo lectura salvo la foto, que el
 * acudiente gestiona en los ciclos 1 y 2 (UserPolicy::uploadPhoto).
 */
#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]
class ChildProfile extends Component
{
    use SelectsChild;
    use WithFileUploads;

    public bool $dialog = false;

    public $photo = null;

    public function updatedChildUuid(): void
    {
        $this->close();
    }

    public function open(): void
    {
        $this->authorize('uploadPhoto', $this->selectedChild());
        $this->resetValidation();
        $this->dialog = true;
    }

    public function close(): void
    {
        $this->resetValidation();
        $this->reset('dialog', 'photo');
    }

    public function savePhoto(): void
    {
        $child = $this->selectedChild();
        abort_if($child === null, 404);
        $this->authorize('uploadPhoto', $child);

        $this->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:8192'], attributes: ['photo' => 'foto']);

        app(UploadStudentPhotoAction::class)->execute(auth()->user(), $child, $this->photo);

        $this->close();
    }

    public function removePhoto(): void
    {
        $child = $this->selectedChild();
        abort_if($child === null, 404);

        app(RemoveStudentPhotoAction::class)->execute(auth()->user(), $child);

        $this->close();
    }

    public function render()
    {
        $children = $this->ownChildren();
        $child = $this->selectedChild($children);

        // Solo nombre y parentesco: nunca teléfono ni correo.
        $guardian = $child?->guardians()->orderByPivot('is_primary_contact', 'desc')->get()
            ->first(fn (User $g): bool => (bool) $g->pivot->is_primary_contact)
            ?? $child?->guardians()->whereKey(auth()->id())->first();

        return view('livewire.parent.child-profile', [
            'children' => $children,
            'child' => $child,
            'guardian' => $guardian === null ? null : ['name' => $guardian->name, 'relationship' => $guardian->pivot->relationship],
            'canPhoto' => $child !== null && auth()->user()->can('uploadPhoto', $child),
        ]);
    }
}
