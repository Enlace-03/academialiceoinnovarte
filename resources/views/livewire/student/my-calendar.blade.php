@php
    $kinds = \App\Livewire\Student\MyCalendar::KINDS;
    $dots = ['overdue' => 'bg-innov-red', 'immediate' => 'bg-innov-orange', 'upcoming' => 'bg-innov-amber', 'delivered' => 'bg-innov-green'];
    $legend = collect($kinds)->map(fn (array $info, string $kind): array => ['dot' => $dots[$kind], 'title' => $info['title'], 'help' => $info['help']])->values();
@endphp

<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Calendario</h1>

    <x-portal.month-calendar :month-start="$monthStart" :today="$today" :marks="$marks" />

    <x-portal.color-legend :items="$legend" columns="sm:grid-cols-2" />

    <section class="flex flex-col gap-3 rounded-[10px] border border-innov-purple bg-innov-purple-soft px-3 py-5 sm:px-6">
        <h2 class="text-xl font-extrabold text-innov-purple">Mis tareas por entregar</h2>
        @forelse ($pending as $entry)
            @include('livewire.student.partials.task-row', ['entry' => $entry, 'showDate' => true])
        @empty
            <x-portal.empty-state>No tienes tareas por entregar este mes.</x-portal.empty-state>
        @endforelse
    </section>

    @if ($dayEntries)
        @php $title = \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Carbon::parse($selectedDate)->locale('es')->translatedFormat('l j \d\e F')); @endphp
        <x-portal.modal :title="$title" close="$wire.closeDay()" max-width="max-w-[720px]">
            <p class="text-base font-extrabold text-innov-purple">Tareas de este día</p>
            <div class="flex flex-col gap-2.5">
                @foreach ($dayEntries as $entry)
                    @include('livewire.student.partials.task-row', ['entry' => $entry, 'showDate' => false])
                @endforeach
            </div>
            <x-portal.button size="md" wire:click="closeDay" class="self-end max-sm:min-h-11 max-sm:w-full">Listo</x-portal.button>
        </x-portal.modal>
    @endif
</div>
