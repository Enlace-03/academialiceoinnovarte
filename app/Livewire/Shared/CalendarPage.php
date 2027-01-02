<?php

declare(strict_types=1);

namespace App\Livewire\Shared;

use App\Modules\Shared\Support\PortalNavigation;
use Livewire\Component;

/** '/calendario': el estudiante ve además sus tareas; los demás, el calendario escolar. */
class CalendarPage extends Component
{
    public function render()
    {
        return view('livewire.shared.calendar-page', [
            'component' => app(PortalNavigation::class)->roleKey(auth()->user()) === 'student'
                ? 'student.my-calendar'
                : 'shared.school-calendar',
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
