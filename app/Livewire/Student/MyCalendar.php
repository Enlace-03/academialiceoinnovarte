<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Livewire\Shared\Concerns\NavigatesMonths;
use App\Livewire\Shared\Concerns\ShowsSchoolEvent;
use App\Modules\Community\Actions\ListSchoolEventsAction;
use App\Modules\Community\Support\SchoolEventPresentation;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Calendario de mes con las actividades del propio estudiante
 * (ResolveStudentActivitiesAction). Una actividad sin fecha no aparece.
 * Suma los eventos del calendario escolar dirigidos al estudiante (punto azul).
 */
class MyCalendar extends Component
{
    /** Orden de los puntos en la celda y en la explicación de colores. */
    public const KINDS = [
        'overdue' => ['title' => 'Vencida', 'help' => 'La fecha ya pasó y todavía no entregaste', 'plural' => 'vencidas'],
        'immediate' => ['title' => 'Inmediata', 'help' => 'Haz la actividad ahora', 'plural' => 'inmediatas'],
        'upcoming' => ['title' => 'Próxima', 'help' => 'Tienes poco tiempo para entregar', 'plural' => 'próximas'],
        'delivered' => ['title' => 'Entregada', 'help' => 'Ya completaste la actividad', 'plural' => 'entregadas'],
    ];

    use NavigatesMonths, ShowsSchoolEvent;

    public function mount(): void
    {
        $this->initMonth();
        $this->initEvent();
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

    private function monthEvents(): Collection
    {
        $from = $this->monthStart();

        return app(ListSchoolEventsAction::class)->execute(auth()->user(), $from, $from->copy()->endOfMonth());
    }

    private function eventsOn(string $date, Collection $events): Collection
    {
        return $events->filter(fn (SchoolEvent $e): bool => $e->start_date->toDateString() <= $date && $e->end_date->toDateString() >= $date)->values();
    }

    /** Puntos y texto accesible de un día. */
    private function dayMark(string $date, Collection $entries, int $events): array
    {
        $colors = ['overdue' => 'bg-innov-red', 'immediate' => 'bg-innov-orange', 'upcoming' => 'bg-innov-amber', 'delivered' => 'bg-innov-green'];
        $present = array_values(array_intersect(array_keys(self::KINDS), $entries->pluck('kind')->all()));

        $summary = collect($present)->map(function (string $kind) use ($entries): string {
            $count = $entries->where('kind', $kind)->count();

            return $count.' '.($count === 1 ? mb_strtolower(self::KINDS[$kind]['title']) : self::KINDS[$kind]['plural']);
        });

        $dots = array_map(fn (string $kind): array => ['kind' => $kind, 'class' => $colors[$kind]], $present);

        if ($events > 0) {
            $summary->push($events.($events === 1 ? ' fecha especial' : ' fechas especiales'));
            $dots[] = ['kind' => 'event', 'class' => 'bg-innov-blue'];
        }

        return [
            'label' => Carbon::parse($date)->locale('es')->translatedFormat('j \d\e F').': '.$summary->join(', ', ' y '),
            'dots' => $dots,
        ];
    }

    public function render()
    {
        $entries = $this->monthEntries();
        $byDate = $entries->groupBy(fn (array $a): string => $a['due_date']->toDateString());

        $events = $this->monthEvents();
        $marks = [];

        for ($day = $this->monthStart(); $day->month === $this->month; $day->addDay()) {
            $date = $day->toDateString();
            $tasks = $byDate->get($date, collect());
            $count = $this->eventsOn($date, $events)->count();

            if ($tasks->isNotEmpty() || $count > 0) {
                $marks[$date] = $this->dayMark($date, $tasks, $count);
            }
        }

        return view('livewire.student.my-calendar', [
            'monthStart' => $this->monthStart(),
            'today' => SchoolEvent::today()->toDateString(),
            'marks' => $marks,
            'byDate' => $byDate,
            'pending' => $entries->where('kind', '!=', 'delivered')->values(),
            'dayEntries' => $this->selectedDate !== null ? $byDate->get($this->selectedDate, collect()) : collect(),
            'events' => $events,
            'dayEvents' => $this->selectedDate !== null ? $this->eventsOn($this->selectedDate, $events) : collect(),
            'types' => SchoolEventPresentation::for('student'),
            'opened' => $this->currentEvent(),
        ]);
    }
}
