<?php

declare(strict_types=1);

namespace App\Livewire\Shared;

use App\Livewire\Shared\Concerns\NavigatesMonths;
use App\Livewire\Shared\Concerns\ShowsSchoolEvent;
use App\Modules\Community\Actions\DeleteSchoolEventAction;
use App\Modules\Community\Actions\ListSchoolEventsAction;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Community\Support\SchoolEventPresentation;
use App\Modules\Shared\Support\PortalNavigation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Calendario escolar de directivos, docentes y acudientes. Solo una ventana a
 * la vez; cada acción vuelve a comprobar SchoolEventPolicy.
 */
class SchoolCalendar extends Component
{
    use NavigatesMonths, ShowsSchoolEvent;

    /** 'new' o el uuid del evento que se edita. */
    public ?string $editing = null;

    public ?string $formDate = null;

    public ?string $createdUuid = null;

    public bool $confirmingDelete = false;

    public bool $rescheduled = false;

    public function mount(): void
    {
        abort_unless(in_array($this->roleKey(), ['parent', 'teacher', 'director'], true), 403);

        $this->initMonth();
        $this->initEvent();
    }

    public function selectDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return;
        }

        $events = $this->eventsOn($date, $this->monthEvents());

        if ($events->count() === 1) {
            $this->openEvent($events->first()->uuid);
        } elseif ($events->isNotEmpty() || Gate::allows('create', SchoolEvent::class)) {
            $this->closeWindows();
            $this->selectedDate = $date;
        }
    }

    public function createEvent(?string $date = null): void
    {
        Gate::authorize('create', SchoolEvent::class);

        $this->closeWindows();
        $this->formDate = $date !== null && $date >= SchoolEvent::today()->toDateString() ? $date : null;
        $this->editing = 'new';
    }

    public function editEvent(string $uuid): void
    {
        $event = SchoolEvent::where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $event);

        $this->closeWindows();
        $this->eventUuid = $uuid;
        $this->editing = $uuid;
    }

    public function closeForm(): void
    {
        $this->editing = null;
    }

    #[On('event-saved')]
    public function eventSaved(string $uuid, bool $isNew, bool $rescheduled): void
    {
        $this->closeWindows();
        $this->eventUuid = $uuid;
        $event = $this->currentEvent();

        if ($event === null) {
            $this->eventUuid = null;

            return;
        }

        $this->year = $event->start_date->year;
        $this->month = $event->start_date->month;

        if ($isNew) {
            $this->createdUuid = $uuid;
            $this->eventUuid = null;
        } else {
            $this->rescheduled = $rescheduled && ! $event->hasEnded();
        }
    }

    public function viewCreated(): void
    {
        $uuid = $this->createdUuid;
        $this->createdUuid = null;

        if ($uuid !== null) {
            $this->openEvent($uuid);
        }
    }

    public function closeCreated(): void
    {
        $this->createdUuid = null;
    }

    public function askDelete(): void
    {
        $event = $this->currentEvent();
        abort_if($event === null, 404);
        Gate::authorize('delete', $event);

        $this->confirmingDelete = true;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
    }

    public function deleteEvent(): void
    {
        $event = $this->currentEvent();
        abort_if($event === null, 404);
        Gate::authorize('delete', $event);

        app(DeleteSchoolEventAction::class)->execute(auth()->user(), $event);
        $this->closeWindows();
        $this->eventUuid = null;
    }

    public function closeEvent(): void
    {
        $this->eventUuid = null;
        $this->rescheduled = false;
        $this->confirmingDelete = false;
    }

    private function closeWindows(): void
    {
        $this->selectedDate = null;
        $this->editing = null;
        $this->createdUuid = null;
        $this->confirmingDelete = false;
        $this->rescheduled = false;
        $this->eventUnavailable = false;
    }

    private function roleKey(): ?string
    {
        return app(PortalNavigation::class)->roleKey(auth()->user());
    }

    private function monthEvents(): Collection
    {
        $start = $this->monthStart();

        return app(ListSchoolEventsAction::class)->execute(auth()->user(), $start, $start->copy()->endOfMonth());
    }

    private function eventsOn(string $date, Collection $events): Collection
    {
        return $events->filter(fn (SchoolEvent $e): bool => $e->start_date->toDateString() <= $date && $e->end_date->toDateString() >= $date)->values();
    }

    /** Puntos (uno por tipo) y texto accesible de cada día con eventos. */
    private function marks(Collection $events, array $types): array
    {
        $marks = [];
        $day = $this->monthStart();
        $end = $day->copy()->endOfMonth();

        for (; $day->lte($end); $day->addDay()) {
            $date = $day->toDateString();
            $onDay = $this->eventsOn($date, $events);

            if ($onDay->isEmpty()) {
                continue;
            }

            $present = array_values(array_intersect(array_keys($types), $onDay->pluck('type')->all()));
            $summary = collect($present)->map(fn (string $type): string => $onDay->where('type', $type)->count().' '.mb_strtolower($types[$type]['label']));

            $marks[$date] = [
                'label' => $day->copy()->locale('es')->translatedFormat('j \d\e F').': '.$summary->join(', ', ' y '),
                'dots' => array_map(fn (string $type): array => ['kind' => $type, 'class' => $types[$type]['dot']], $present),
            ];
        }

        return $marks;
    }

    public function render()
    {
        $roleKey = $this->roleKey();
        $types = SchoolEventPresentation::for($roleKey);
        $events = $this->monthEvents();
        $selected = $this->selectedDate === null ? null : Carbon::parse($this->selectedDate);

        return view('livewire.shared.school-calendar', [
            'isParent' => $roleKey === 'parent',
            'types' => $types,
            'events' => $events,
            'monthStart' => $this->monthStart(),
            'today' => SchoolEvent::today()->toDateString(),
            'marks' => $this->marks($events, $types),
            'canCreate' => Gate::allows('create', SchoolEvent::class),
            'selected' => $selected,
            'dayEvents' => $selected === null ? collect() : $this->eventsOn($this->selectedDate, $events),
            'opened' => $this->currentEvent(),
            'created' => $this->createdUuid === null ? null : SchoolEvent::visibleTo(auth()->user())->where('uuid', $this->createdUuid)->first(),
        ]);
    }
}
