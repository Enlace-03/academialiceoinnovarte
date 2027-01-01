@php
    $monthName = $monthStart->copy()->locale('es')->translatedFormat('F');
    $legend = collect($types)->map(fn (array $t): array => ['dot' => $t['dot'], 'title' => $t['label'], 'help' => $t['help']])->values();
    $dayTitle = fn (string $format): string => $selected === null ? '' : \Illuminate\Support\Str::ucfirst($selected->copy()->locale('es')->translatedFormat($format));
    $dayIsPast = $selected !== null && $selected->toDateString() < $today;
@endphp

<div class="flex flex-col gap-[21px]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-extrabold">{{ $isParent ? 'Calendario' : 'Calendario escolar' }}</h1>
        @if ($canCreate)
            <x-portal.button size="md" wire:click="createEvent" class="!py-[5px] max-sm:min-h-11">
                <x-portal.icon name="plus" class="mr-2 size-4" /> Crear evento
            </x-portal.button>
        @endif
    </div>

    @if ($eventUnavailable)
        <p class="rounded-[10px] border border-innov-orange bg-innov-orange-soft px-4 py-3 text-base font-medium" role="alert">Este evento ya no está disponible.</p>
    @endif

    <x-portal.month-calendar :month-start="$monthStart" :today="$today" :marks="$marks" :clickable="$canCreate ? 'all' : 'marked'" />

    <x-portal.color-legend :items="$legend" heading-class="text-innov-ink" :title-class="$isParent ? 'text-lg' : 'text-xl'" :help-class="$isParent ? 'text-sm' : 'text-base'" />

    <section class="flex flex-col gap-3 rounded-[10px] border border-innov-purple bg-innov-purple-soft px-3 py-5 sm:px-[27px]">
        <h2 class="text-xl font-extrabold text-innov-purple">{{ $isParent ? 'Fechas' : 'Actividades' }} de {{ $monthName }}</h2>
        @forelse ($events as $event)
            <x-portal.event-row :$event :type="$types[$event->type]" :compact="$isParent" :can-edit="! $isParent && auth()->user()->can('update', $event)" wire:key="fila-{{ $event->uuid }}" />
        @empty
            <x-portal.empty-state>No hay eventos este mes.</x-portal.empty-state>
        @endforelse
    </section>

    @if ($editing !== null)
        <livewire:staff.event-form :event-uuid="$editing === 'new' ? null : $editing" :date="$formDate" :key="'form-'.$editing.$formDate" />
    @elseif ($confirmingDelete && $opened)
        <x-portal.modal title="¿Eliminar este evento?" icon="trash" icon-class="text-innov-red" close="$wire.cancelDelete()">
            @include('livewire.shared.partials.event-card', ['event' => $opened])
            <p class="rounded-[10px] border border-innov-red bg-innov-red-soft px-4 py-3 text-base font-medium">
                El evento saldrá del calendario de todas las personas invitadas{{ $opened->hasEnded() ? '' : ' y les enviaremos un aviso' }}. Esta acción no se puede deshacer.
            </p>
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" wire:click="cancelDelete" class="max-sm:min-h-11">Cancelar</x-portal.button>
                <x-portal.button variant="danger" size="md" wire:click="deleteEvent" wire:loading.attr="disabled" class="max-sm:min-h-11">Sí, eliminar</x-portal.button>
            </div>
        </x-portal.modal>
    @elseif ($created)
        <x-portal.modal title="Tu evento quedó creado" icon="check" icon-class="text-innov-green" close="$wire.closeCreated()">
            @include('livewire.shared.partials.event-card', ['event' => $created])
            <p class="rounded-[10px] border border-innov-green bg-innov-green-pale px-4 py-3 text-base font-medium" role="status">Ya aparece en el calendario y enviamos un aviso a quienes participan.</p>
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" wire:click="viewCreated" class="max-sm:min-h-11">Ver evento</x-portal.button>
                <x-portal.button size="md" wire:click="closeCreated" class="max-sm:min-h-11">Listo</x-portal.button>
            </div>
        </x-portal.modal>
    @elseif ($opened)
        @include('livewire.shared.partials.event-details', [
            'event' => $opened,
            'type' => $types[$opened->type],
            'canEdit' => auth()->user()->can('update', $opened),
            'canDelete' => auth()->user()->can('delete', $opened),
            'rescheduled' => $rescheduled,
        ])
    @elseif ($selected && $dayEvents->isEmpty())
        <x-portal.modal :title="$dayTitle('j \d\e F')" close="$wire.closeDay()">
            <div class="flex flex-col items-center gap-2 rounded-[10px] bg-innov-bg px-6 py-7 text-center">
                <x-portal.icon name="calendar" class="size-14 text-innov-purple" />
                <p class="text-xl font-extrabold">No hay eventos en esta fecha</p>
                @unless ($dayIsPast)
                    <p class="text-base font-medium">Puedes crear uno para este día.</p>
                @endunless
            </div>
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" wire:click="closeDay" class="max-sm:min-h-11">Cerrar</x-portal.button>
                @unless ($dayIsPast)
                    <x-portal.button size="md" wire:click="createEvent('{{ $selected->toDateString() }}')" class="max-sm:min-h-11">
                        <x-portal.icon name="plus" class="mr-2 size-4" /> Crear evento
                    </x-portal.button>
                @endunless
            </div>
        </x-portal.modal>
    @elseif ($selected)
        <x-portal.modal :title="$dayTitle('l j \d\e F')" close="$wire.closeDay()" max-width="max-w-[720px]">
            <div class="flex flex-col gap-2.5">
                @foreach ($dayEvents as $event)
                    <x-portal.event-row :$event :type="$types[$event->type]" :show-date="false" :compact="$isParent" wire:key="dia-evento-{{ $event->uuid }}" />
                @endforeach
            </div>
            <div class="flex flex-wrap justify-end gap-3">
                @if ($canCreate && ! $dayIsPast)
                    <x-portal.button variant="secondary" size="md" wire:click="createEvent('{{ $selected->toDateString() }}')" class="max-sm:min-h-11">Crear evento</x-portal.button>
                @endif
                <x-portal.button size="md" wire:click="closeDay" class="max-sm:min-h-11">Listo</x-portal.button>
            </div>
        </x-portal.modal>
    @endif
</div>
