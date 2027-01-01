<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Livewire\Shared\Concerns\NavigatesMonths;
use App\Modules\Community\Models\SchoolEvent;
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

    use NavigatesMonths;

    public function mount(): void
    {
        $this->initMonth();
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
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

    /** Puntos y texto accesible de un día. */
    private function dayMark(string $date, Collection $entries): array
    {
        $colors = ['overdue' => 'bg-innov-red', 'immediate' => 'bg-innov-orange', 'upcoming' => 'bg-innov-amber', 'delivered' => 'bg-innov-green'];
        $present = array_values(array_intersect(array_keys(self::KINDS), $entries->pluck('kind')->all()));

        $summary = collect($present)->map(function (string $kind) use ($entries): string {
            $count = $entries->where('kind', $kind)->count();

            return $count.' '.($count === 1 ? mb_strtolower(self::KINDS[$kind]['title']) : self::KINDS[$kind]['plural']);
        });

        return [
            'label' => Carbon::parse($date)->locale('es')->translatedFormat('j \d\e F').': '.$summary->join(', ', ' y '),
            'dots' => array_map(fn (string $kind): array => ['kind' => $kind, 'class' => $colors[$kind]], $present),
        ];
    }

    public function render()
    {
        $entries = $this->monthEntries();
        $byDate = $entries->groupBy(fn (array $a): string => $a['due_date']->toDateString());

        $marks = $byDate->map(fn (Collection $day, string $date): array => $this->dayMark($date, $day))->all();

        return view('livewire.student.my-calendar', [
            'monthStart' => $this->monthStart(),
            'today' => SchoolEvent::today()->toDateString(),
            'marks' => $marks,
            'byDate' => $byDate,
            'pending' => $entries->where('kind', '!=', 'delivered')->values(),
            'dayEntries' => $this->selectedDate !== null ? $byDate->get($this->selectedDate) : null,
        ]);
    }
}
