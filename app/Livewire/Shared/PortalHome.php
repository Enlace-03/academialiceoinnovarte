<?php

declare(strict_types=1);

namespace App\Livewire\Shared;

use App\Modules\Shared\Support\PortalNavigation;
use Filament\Facades\Filament;
use Livewire\Component;

/**
 * La raíz '/': muestra el escritorio que corresponde al rol.
 *
 * El personal sin escritorio propio (secretary, super_admin) se sigue mandando
 * a /academia. No hay riesgo de bucle: isStaff() es la misma condición que
 * canAccessPanel('academic'), y Filament responde 403, nunca un redirect a '/'.
 */
class PortalHome extends Component
{
    public function mount(): void
    {
        if (app(PortalNavigation::class)->roleKey(auth()->user()) === null && auth()->user()->isStaff()) {
            $this->redirect(Filament::getPanel('academic')->getUrl());
        }
    }

    public function render()
    {
        return view('livewire.shared.portal-home', [
            'dashboard' => [
                'student' => 'student.student-dashboard',
                'parent' => 'parent.parent-dashboard',
                'teacher' => 'staff.teacher-dashboard',
                'director' => 'staff.director-dashboard',
            ][app(PortalNavigation::class)->roleKey(auth()->user())] ?? null,
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
