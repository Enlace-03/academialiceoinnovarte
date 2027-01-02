<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Models\User;
use App\Modules\Assessment\Actions\ConfirmAgendaNoteAction;
use App\Modules\Assessment\Actions\ListAgendaNotesAction;
use App\Modules\Assessment\Actions\MarkAgendaNoteReadAction;
use App\Modules\Assessment\Actions\WithdrawAgendaNoteAction;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Assessment\Support\AgendaNoteTypes;
use App\Modules\Community\Support\ContactDirectory;
use App\Modules\Institution\Models\SchoolGrade;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Agenda estudiantil, la misma pantalla para los cuatro roles. */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class AgendaPage extends Component
{
    private const PAGE_SIZE = 20;

    private const FILTERS = ['student', 'grade', 'type', 'teacher', 'month'];

    #[Url(as: 'estudiante')]
    public string $student = '';

    #[Url(as: 'grupo')]
    public string $grade = '';

    #[Url(as: 'tipo')]
    public string $type = '';

    #[Url(as: 'docente')]
    public string $teacher = '';

    #[Url(as: 'mes')]
    public string $month = '';

    #[Url(as: 'hijo')]
    public string $childUuid = '';

    #[Locked]
    public ?string $openUuid = null;

    public bool $withdrawing = false;

    public int $limit = self::PAGE_SIZE;

    public function mount(?string $uuid = null): void
    {
        $this->authorizeAccess();

        if ($uuid !== null) {
            $note = Observation::query()->shared()->where('uuid', $uuid)->first();
            abort_if($note === null, 404);
            $this->authorize('view', $note);

            // Desde un aviso de otro hijo: la pantalla cambia a ese hijo.
            if (auth()->user()->hasRole('parent')) {
                $this->childUuid = $note->student->uuid;
            }

            $this->show($note);
        }

        if (auth()->user()->hasRole('parent')) {
            $this->childUuid = $this->child()?->uuid ?? '';
        }
    }

    public function open(string $uuid): void
    {
        $note = Observation::query()->shared()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('view', $note);
        $this->show($note);
    }

    #[On('agenda-open')]
    public function openSent(string $uuid): void
    {
        $this->open($uuid);
    }

    #[On('agenda-updated')]
    public function refreshList(): void {}

    public function close(): void
    {
        $this->openUuid = null;
        $this->withdrawing = false;
    }

    public function confirm(): void
    {
        app(ConfirmAgendaNoteAction::class)->execute($this->openNote(), auth()->user());
    }

    public function askWithdraw(): void
    {
        $this->authorize('withdraw', $this->openNote());
        $this->withdrawing = true;
    }

    public function cancelWithdraw(): void
    {
        $this->withdrawing = false;
    }

    public function withdraw(): void
    {
        app(WithdrawAgendaNoteAction::class)->execute($this->openNote(), auth()->user());
        $this->close();
    }

    public function filter(string $name, string $value): void
    {
        abort_unless(in_array($name, self::FILTERS, true), 404);
        $this->{$name} = $value;
        $this->limit = self::PAGE_SIZE;
    }

    public function clearFilters(): void
    {
        $this->reset(...self::FILTERS);
        $this->limit = self::PAGE_SIZE;
    }

    public function updatedChildUuid(): void
    {
        $this->clearFilters();
        $this->close();
    }

    public function showMore(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    private function show(Observation $note): void
    {
        $this->openUuid = $note->uuid;
        $this->withdrawing = false;
        app(MarkAgendaNoteReadAction::class)->execute($note, auth()->user());
    }

    private function openNote(): Observation
    {
        $note = Observation::query()->shared()->where('uuid', $this->openUuid)->firstOrFail();
        $this->authorize('view', $note);

        return $note;
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole(['student', 'parent']) || $user->can('viewAny', Observation::class), 403);
    }

    /** El hijo elegido. Un uuid ajeno en la dirección es 404. */
    private function child(?Collection $children = null): ?User
    {
        if (! auth()->user()->hasRole('parent')) {
            return null;
        }

        $children ??= $this->children();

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

    private function children(): Collection
    {
        return auth()->user()->children()->active()->orderBy('name')->get()->toBase();
    }

    public function render()
    {
        $this->authorizeAccess();

        $user = auth()->user();
        $family = $user->hasAnyRole(['student', 'parent']);
        $children = $user->hasRole('parent') ? $this->children() : collect();
        $child = $this->child($children);
        $list = app(ListAgendaNotesAction::class);

        $query = $list->execute($user, [
            'student' => $this->student, 'grade' => $this->grade, 'type' => $this->type,
            'teacher' => $this->teacher, 'month' => $this->month,
        ], $child);
        $total = (clone $query)->count();
        $notes = $query->with(['student.guardians', 'teacher', 'schoolGrade', 'reads'])->limit($this->limit)->get();

        // Cada filtro ofrece solo lo que existe en lo que esta persona puede ver.
        $visible = $list->visible($user, $child)->get(['id', 'student_id', 'teacher_id', 'school_grade_id', 'type', 'shared_at']);
        $people = User::query()->whereKey($visible->pluck($family ? 'teacher_id' : 'student_id')->unique())->orderBy('name')->pluck('name', 'uuid');
        $types = $visible->pluck('type')->unique();

        $open = null;

        if ($this->openUuid !== null) {
            $open = Observation::query()->shared()->where('uuid', $this->openUuid)
                ->with(['student.guardians', 'teacher', 'schoolGrade', 'reads', 'attachments'])->first();

            if ($open === null || ! $user->can('view', $open)) {
                $open = null;
                $this->openUuid = null;
            }
        }

        $primary = $open?->student->primaryGuardian();
        $directory = app(ContactDirectory::class);

        return view('livewire.agenda.agenda-page', [
            'family' => $family,
            'children' => $children,
            'child' => $child,
            'notes' => $notes,
            'hasMore' => $total > $notes->count(),
            'filtered' => collect(self::FILTERS)->contains(fn (string $f) => $this->{$f} !== ''),
            'people' => $people->prepend('Todos', '')->all(),
            'grades' => $family ? [] : SchoolGrade::query()->whereKey($visible->pluck('school_grade_id')->filter()->unique())
                ->orderBy('level')->pluck('name', 'id')->prepend('Todos', '')->all(),
            'months' => $family ? $visible->map(fn (Observation $n) => $n->shared_at->copy()->setTimezone(config('innovartec.timezone'))->format('Y-m'))
                ->unique()->sortDesc()->mapWithKeys(fn (string $m) => [$m => ucfirst(Carbon::parse($m.'-01')->locale('es')->translatedFormat('F Y'))])
                ->prepend('Todos', '')->all() : [],
            'types' => ['' => 'Todas'] + collect(AgendaNoteTypes::ALL)->filter(fn ($v, $k) => $types->contains($k))->map(fn ($v) => $v['label'])->all(),
            'canCreate' => $user->can('create', Observation::class),
            'open' => $open,
            'writeTo' => match (true) {
                $open === null => null,
                $family => $directory->canTalk($user, $open->teacher) ? $open->teacher : null,
                default => $primary !== null && $directory->canTalk($user, $primary) ? $primary : null,
            },
            'canWithdraw' => $open !== null && ! $family && $user->can('withdraw', $open),
        ]);
    }
}
