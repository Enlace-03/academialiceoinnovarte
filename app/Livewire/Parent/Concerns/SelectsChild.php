<?php

declare(strict_types=1);

namespace App\Livewire\Parent\Concerns;

use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Qué hijo está viendo el acudiente: el de la URL (?hijo=), si no el último
 * elegido (sesión) y si no el primero por nombre. Un UUID ajeno en la URL es
 * 404; uno guardado que ya no corresponde se ignora.
 */
trait SelectsChild
{
    #[Url(as: 'hijo')]
    public string $childUuid = '';

    public function mountSelectsChild(): void
    {
        abort_unless(auth()->user()->hasRole('parent'), 403);

        $this->childUuid = $this->selectedChild()?->uuid ?? '';
    }

    protected function ownChildren(): Collection
    {
        return auth()->user()->children()->active()->with('schoolGrade.cycle')->orderBy('name')->get()->toBase();
    }

    protected function selectedChild(?Collection $children = null): ?User
    {
        abort_unless(auth()->user()->hasRole('parent'), 403);

        $children ??= $this->ownChildren();

        if ($this->childUuid !== '') {
            $child = $children->firstWhere('uuid', $this->childUuid);
            abort_if($child === null, 404);
        } else {
            $child = $children->firstWhere('uuid', session('portal_child')) ?? $children->first();
        }

        if ($child !== null) {
            session(['portal_child' => $child->uuid]);
        }

        return $child;
    }
}
