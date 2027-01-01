<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Calendario de mes con las actividades del propio estudiante
 * (ResolveStudentActivitiesAction). Una actividad sin fecha no aparece.
 * Eventos del colegio: llegan con el calendario escolar (E3).
 */
#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]
class MyCalendar extends Component
{
    /** Orden de los puntos en la celda y en la explicación de colores. */
    public const KINDS = [
        'overdue' => ['title' => 'Vencida', 'help' => 'La fecha ya pasó y todavía no entregaste', 'plural' => 'vencidas'],
        'immediate' => ['title' => 'Inmediata', 'help' => 'Haz la actividad ahora', 'plural' => 'inmediatas'],
        'upcoming' => ['title' => 'Próxima', 'help' => 'Tienes poco tiempo para entregar', 'plural' => 'próximas'],
        'delivered' => ['title' => 'Entregada', 'help' => 'Ya completaste la actividad', 'plural' => 'entregadas'],
    ];

    public int $year;

    public int $month;

    /** Día con la ventana abierta. */
    public ?string $selectedDate = null;

    public function mount(): void
    {
        $this->year = (int) now()->year;
        $this->month = (int) now()->month;
    }

    public function previousMonth(): void
    {
        $this->goTo($this->monthStart()->subMonthNoOverflow());
    }

    public function nextMonth(): void
    {
        $this->goTo($this->monthStart()->addMonthNoOverflow());
    }

    private function goTo(Carbon $month): void
    {
        $this->year = $month->year;
        $this->month = $month->month;
        $this->selectedDate = null;
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function closeDay(): void
    {
        $this->selectedDate = null;
    }

    private function monthStart(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1)->startOfDay();
    }

    /**
     * Actividades con fecha en el mes visible, por fecha, con 'kind': el color
     * del calendario. Una devuelta toma el color de su fecha.
     */
    public function monthEntries(): Collection
    {
        $action = app(ResolveStudentActivitiesAction::class);
        $from = $this->monthStart();

        return $action->execute(auth()->user(), from: $from, to: $from->copy()->endOfMonth())
            ->map(fn (array $a): array => $a + ['kind' => in_array($a['state'], ['delivered', 'graded'], true)
                ? 'delivered'
                : $action->dateState($a['due_date'])])
            ->sortBy(fn (array $a): string => $a['due_date']->toDateString())
            ->values();
    }

    public function render()
    {
        $entries = $this->monthEntries();
        $byDate = $entries->groupBy(fn (array $a): string => $a['due_date']->toDateString());

        return view('livewire.student.my-calendar', [
            'monthStart' => $this->monthStart(),
            'byDate' => $byDate,
            'pending' => $entries->where('kind', '!=', 'delivered')->values(),
            'dayEntries' => $this->selectedDate !== null ? $byDate->get($this->selectedDate) : null,
        ]);
    }
}
