@php
    $kinds = \App\Livewire\Student\MyCalendar::KINDS;
    $dots = ['overdue' => 'bg-innov-red', 'immediate' => 'bg-innov-orange', 'upcoming' => 'bg-innov-amber', 'delivered' => 'bg-innov-green'];
    $monthName = $monthStart->copy()->locale('es')->translatedFormat('F');
    $today = today()->toDateString();
    $day = $monthStart->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
    $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
    $nav = 'inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-[40px] px-3 text-xs font-extrabold text-innov-title hover:bg-innov-bg';
@endphp

<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Calendario</h1>

    <section class="flex flex-col gap-[17px] rounded-[10px] border border-innov-ink bg-white px-2 py-4 sm:px-[27px] sm:py-[30px]">
        <div class="flex items-center justify-between gap-2">
            <button type="button" wire:click="previousMonth" class="{{ $nav }}">
                <x-portal.icon name="left" class="size-4" /> Anterior
            </button>
            <h2 class="text-xl font-extrabold capitalize" aria-live="polite">{{ $monthName }} {{ $monthStart->year }}</h2>
            <button type="button" wire:click="nextMonth" class="{{ $nav }}">
                Siguiente <x-portal.icon name="right" class="size-4" />
            </button>
        </div>

        <div class="grid grid-cols-7 rounded-[5px] bg-innov-line py-2 text-center text-sm font-extrabold" aria-hidden="true">
            @foreach (['Lun' => 'L', 'Mar' => 'M', 'Mié' => 'M', 'Jue' => 'J', 'Vie' => 'V', 'Sáb' => 'S', 'Dom' => 'D'] as $long => $short)
                <span><span class="sm:hidden">{{ $short }}</span><span class="hidden sm:inline">{{ $long }}</span></span>
            @endforeach
        </div>

        <div class="grid grid-cols-7 gap-x-1 gap-y-2 sm:gap-x-2.5 sm:gap-y-3">
            @while ($day->lte($gridEnd))
                @php
                    $key = $day->toDateString();
                    $inMonth = $day->month === $monthStart->month;
                    $entries = $inMonth ? $byDate->get($key) : null;
                    $present = $entries ? array_values(array_intersect(array_keys($kinds), $entries->pluck('kind')->all())) : [];
                    $cell = 'flex h-[52px] min-w-0 flex-col items-start gap-1 rounded-[5px] border border-innov-line p-1 text-left sm:h-[84px] sm:p-2';
                @endphp
                @if ($entries)
                    @php
                        $label = $day->copy()->locale('es')->translatedFormat('j \d\e F').': '.collect($present)->map(function ($kind) use ($entries, $kinds) {
                            $count = $entries->where('kind', $kind)->count();

                            return $count.' '.($count === 1 ? mb_strtolower($kinds[$kind]['title']) : $kinds[$kind]['plural']);
                        })->join(', ', ' y ');
                    @endphp
                    <button type="button" wire:click="selectDate('{{ $key }}')" aria-label="{{ $label }}" aria-haspopup="dialog" wire:key="dia-{{ $key }}"
                        @class([$cell, 'cursor-pointer hover:border-innov-purple focus-visible:outline-2 focus-visible:outline-innov-purple', 'bg-innov-lilac' => $key === $today])>
                        <span class="text-sm font-extrabold">{{ $day->day }}</span>
                        <span class="flex flex-wrap gap-0.5 sm:gap-1">
                            @foreach ($present as $kind)
                                <span class="size-2 rounded-full sm:size-4 {{ $dots[$kind] }}" data-kind="{{ $kind }}"></span>
                            @endforeach
                        </span>
                    </button>
                @else
                    <div wire:key="dia-{{ $key }}" @class([$cell, 'opacity-40' => ! $inMonth, 'bg-innov-lilac' => $key === $today])>
                        <span class="text-sm font-extrabold">{{ $day->day }}</span>
                    </div>
                @endif
                @php $day->addDay(); @endphp
            @endwhile
        </div>
    </section>

    <section class="flex flex-col gap-3 rounded-[10px] border border-innov-purple bg-innov-purple-soft p-5">
        <h2 class="text-xl font-extrabold text-innov-purple">¿Qué significan los colores?</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($kinds as $kind => $info)
                <div class="flex items-center gap-3 rounded-[10px] bg-white px-4 py-3">
                    <span class="size-8 shrink-0 rounded-full {{ $dots[$kind] }}" aria-hidden="true"></span>
                    <div>
                        <p class="text-lg font-extrabold">{{ $info['title'] }}</p>
                        <p class="text-sm font-medium">{{ $info['help'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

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
