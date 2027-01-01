{{--
    Mes con un botón por día. El componente Livewire expone previousMonth,
    nextMonth y selectDate.
    $marks: 'Y-m-d' => ['label' => texto del día, 'dots' => [['kind' => .., 'class' => ..]]].
    $clickable: 'marked' solo días con marcas; 'all' todos los del mes.
--}}
@props(['monthStart', 'today', 'marks' => [], 'clickable' => 'marked'])
@php
    $monthName = $monthStart->copy()->locale('es')->translatedFormat('F');
    $day = $monthStart->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
    $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
    $nav = 'inline-flex min-h-11 min-w-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-[40px] bg-innov-title px-3 py-[9px] sm:min-w-0 text-xs font-extrabold text-white hover:bg-innov-purple sm:min-h-0 sm:px-6 [&_span]:bg-white';
    $cell = 'flex h-[52px] min-w-0 flex-col items-start gap-1 rounded-[5px] border border-innov-line p-1 text-left sm:h-[84px] sm:px-[9px] sm:py-2';
@endphp
<section class="flex flex-col gap-[17px] rounded-[10px] border border-innov-ink bg-white px-2 py-4 sm:px-[27px] sm:py-[30px]">
    <div class="flex items-center justify-between gap-2">
        <button type="button" wire:click="previousMonth" class="{{ $nav }}">
            <x-portal.icon name="left" class="size-4" /> <b class="sr-only sm:not-sr-only">Anterior</b>
        </button>
        <h2 class="text-xl font-extrabold capitalize" aria-live="polite">{{ $monthName }} {{ $monthStart->year }}</h2>
        <button type="button" wire:click="nextMonth" class="{{ $nav }}">
            <b class="sr-only sm:not-sr-only">Siguiente</b> <x-portal.icon name="right" class="size-4" />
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
                $mark = $inMonth ? ($marks[$key] ?? null) : null;
            @endphp
            @if ($inMonth && ($mark || $clickable === 'all'))
                <button type="button" wire:click="selectDate('{{ $key }}')" wire:key="dia-{{ $key }}" aria-haspopup="dialog"
                    aria-label="{{ $mark['label'] ?? $day->copy()->locale('es')->translatedFormat('j \d\e F') }}"
                    @class([$cell, 'cursor-pointer hover:border-innov-purple focus-visible:outline-2 focus-visible:outline-innov-purple', 'bg-innov-lilac' => $key === $today])>
                    <span class="text-sm font-extrabold">{{ $day->day }}</span>
                    <span class="flex flex-wrap gap-0.5 sm:gap-1">
                        @foreach ($mark['dots'] ?? [] as $dot)
                            <span class="size-2 rounded-full sm:size-4 {{ $dot['class'] }}" data-kind="{{ $dot['kind'] }}"></span>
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
