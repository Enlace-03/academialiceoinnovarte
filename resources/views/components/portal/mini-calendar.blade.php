{{-- Mes actual con un punto en los días con entrega. $dates: fechas 'Y-m-d'. --}}
@props(['dates' => []])
@php
    $today = now();
    $first = $today->copy()->startOfMonth();
    $offset = $first->dayOfWeekIso - 1;
    $marked = collect($dates)->flip();
@endphp
<div>
    <p class="mb-2 text-base font-extrabold text-innov-purple capitalize">{{ $first->locale('es')->translatedFormat('F Y') }}</p>
    <div class="mb-1.5 grid grid-cols-7 rounded-[5px] bg-innov-line py-0.5 text-center text-xs font-extrabold" aria-hidden="true">
        @foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $day)
            <span>{{ $day }}</span>
        @endforeach
    </div>
    <div class="grid grid-cols-7 gap-[5px]">
        @for ($i = 0; $i < $offset; $i++)
            <span></span>
        @endfor
        @for ($day = 1; $day <= $first->daysInMonth; $day++)
            @php $has = $marked->has($first->copy()->day($day)->toDateString()); @endphp
            <span @class(['flex h-[34px] flex-col items-start rounded-[5px] border border-innov-line px-1.5 py-0.5 text-xs font-extrabold', 'bg-innov-lilac' => $day === $today->day])>
                {{ $day }}
                @if ($has)
                    <span class="size-2 rounded-full bg-innov-orange" aria-hidden="true"></span>
                    <span class="sr-only">tiene entrega</span>
                @endif
            </span>
        @endfor
    </div>
</div>
