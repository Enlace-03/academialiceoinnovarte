<?php

declare(strict_types=1);

namespace App\Livewire\Shared\Concerns;

use App\Modules\Community\Models\SchoolEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Mes visible de un calendario y el día con la ventana abierta. */
trait NavigatesMonths
{
    public int $year;

    public int $month;

    public ?string $selectedDate = null;

    private function initMonth(): void
    {
        $today = SchoolEvent::today();
        $this->year = $today->year;
        $this->month = $today->month;
    }

    public function previousMonth(): void
    {
        $this->goTo($this->monthStart()->subMonthNoOverflow());
    }

    public function nextMonth(): void
    {
        $this->goTo($this->monthStart()->addMonthNoOverflow());
    }

    public function closeDay(): void
    {
        $this->selectedDate = null;
    }

    private function goTo(CarbonInterface $month): void
    {
        $this->year = $month->year;
        $this->month = $month->month;
        $this->selectedDate = null;
    }

    private function monthStart(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1)->startOfDay();
    }
}
