<?php

declare(strict_types=1);

namespace App\Livewire\Shared\Concerns;

use App\Modules\Community\Models\SchoolEvent;
use Livewire\Attributes\Url;

/**
 * Evento abierto en un calendario (?evento=uuid). Uno eliminado, inexistente
 * o ajeno dan el mismo aviso: los avisos viejos de la campanita apuntan aquí.
 */
trait ShowsSchoolEvent
{
    #[Url(as: 'evento')]
    public ?string $eventUuid = null;

    public bool $eventUnavailable = false;

    private function initEvent(): void
    {
        if ($this->eventUuid === null) {
            return;
        }

        $event = $this->currentEvent();

        if ($event === null) {
            $this->eventUnavailable = true;
            $this->eventUuid = null;

            return;
        }

        $this->year = $event->start_date->year;
        $this->month = $event->start_date->month;
    }

    public function openEvent(string $uuid): void
    {
        $this->selectedDate = null;
        $this->eventUuid = $uuid;
        $this->eventUnavailable = $this->currentEvent() === null;

        if ($this->eventUnavailable) {
            $this->eventUuid = null;
        }
    }

    public function closeEvent(): void
    {
        $this->eventUuid = null;
    }

    private function currentEvent(): ?SchoolEvent
    {
        if ($this->eventUuid === null) {
            return null;
        }

        return SchoolEvent::query()
            ->visibleTo(auth()->user())
            ->with('grades.cycle.schoolGrades')
            ->where('uuid', $this->eventUuid)
            ->first();
    }
}
