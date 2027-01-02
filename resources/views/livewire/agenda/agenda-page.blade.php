@php
    use App\Modules\Assessment\Support\AgendaNoteTypes;
    use App\Modules\Assessment\Support\AgendaPresentation;

    $me = auth()->user();
    $intro = match (true) {
        $me->hasRole('student') => 'Notas y llamados de atención que te envían tus docentes.',
        $me->hasRole('parent') => 'Notas y llamados de atención que envían los docentes sobre el estudiante. También le llegan al estudiante.',
        $canCreate => 'Notas sobre el proceso de los estudiantes. Le llegan al estudiante y a su acudiente.',
        default => 'Notas que los docentes envían a los estudiantes y sus acudientes.',
    };
    $chip = 'inline-block rounded-[40px] px-3 py-0.5 text-sm font-extrabold';
@endphp
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-extrabold">Agenda estudiantil</h1>
        @if ($canCreate)
            <x-portal.button size="md" x-on:click="$dispatch('new-agenda-note')" class="max-sm:min-h-11">+ Nueva nota</x-portal.button>
        @endif
    </div>
    <p class="text-base font-medium">{{ $intro }}</p>

    @if ($children->isNotEmpty())
        <x-portal.child-selector :children="$children" :child="$child" />
    @endif

    <div class="grid gap-3 md:grid-cols-3">
        @if ($family)
            <x-portal.listbox name="teacher" label="Docente" :value="$teacher" :options="$people" />
            <x-portal.listbox name="month" label="Mes" :value="$month" :options="$months" />
        @else
            <x-portal.listbox name="student" label="Estudiante" :value="$student" :options="$people" />
            <x-portal.listbox name="grade" label="Grupo" :value="$grade" :options="$grades" />
        @endif
        <x-portal.listbox name="type" label="Tipo de nota" :value="$type" :options="$types" />
    </div>

    <ul class="flex flex-col gap-3">
        @forelse ($notes as $note)
            @php
                $status = AgendaPresentation::status($note, $me);
                $name = $family ? $note->teacher->name : $note->student->name;
            @endphp
            <li wire:key="n-{{ $note->uuid }}" class="flex flex-wrap items-center gap-4 rounded-[10px] border border-innov-ink bg-white p-4">
                @if ($family)
                    <span class="flex h-[68px] w-14 shrink-0 items-center justify-center rounded-[10px] bg-innov-lilac">
                        <x-portal.icon name="user" class="size-7 text-innov-purple" />
                    </span>
                @else
                    <x-portal.avatar :user="$note->student" class="size-14" />
                @endif
                <div class="min-w-0 flex-1 basis-52">
                    <p class="flex flex-wrap items-center gap-2">
                        <span class="text-lg font-extrabold [overflow-wrap:anywhere]">{{ $name }}</span>
                        <span class="{{ $chip }} {{ AgendaNoteTypes::ALL[$note->type]['chip'] }}">{{ AgendaNoteTypes::ALL[$note->type]['label'] }}</span>
                    </p>
                    <p @class(['line-clamp-2 [overflow-wrap:anywhere]', 'font-extrabold' => $status['pending'], 'font-medium' => ! $status['pending']])>{{ $note->content }}</p>
                    <p class="text-sm font-medium text-innov-muted">
                        @if (! $family && $note->schoolGrade){{ $note->schoolGrade->name }} · @endif{{ AgendaPresentation::date($note->shared_at) }} · {{ $status['label'] }}
                    </p>
                </div>
                <x-portal.button wire:click="open('{{ $note->uuid }}')" size="md" class="max-sm:min-h-11" aria-label="Ver nota de {{ $name }}">Ver nota</x-portal.button>
            </li>
        @empty
            <li class="flex flex-wrap items-center gap-3">
                @if ($filtered)
                    <x-portal.empty-state>No hay notas con ese filtro.</x-portal.empty-state>
                    <x-portal.button variant="secondary" wire:click="clearFilters">Quitar filtros</x-portal.button>
                @else
                    <x-portal.empty-state>Todavía no hay notas en la agenda.</x-portal.empty-state>
                @endif
            </li>
        @endforelse
    </ul>

    @if ($hasMore)
        <x-portal.button variant="secondary" size="md" wire:click="showMore" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
    @endif

    @if ($open)
        @include('livewire.agenda.partials.note')
    @endif

    @if ($canCreate)
        <livewire:agenda.agenda-note-form :para="(string) request()->query('nueva', '')" />
    @endif
</div>
