{{-- Mes actual con puntos. $marks: 'Y-m-d' => [['class' => color, 'text' => texto oculto]]. --}}
@props(['marks' => []])
@php
    $today = \App\Modules\Community\Models\SchoolEvent::today();
    $first = $today->startOfMonth();
    $offset = $first->dayOfWeekIso - 1;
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
            @php $dayMarks = $marks[$first->setDay($day)->toDateString()] ?? []; @endphp
            <span @class(['flex h-[34px] flex-col items-start rounded-[5px] border border-innov-line px-1.5 py-0.5 text-xs font-extrabold', 'bg-innov-lilac' => $day === $today->day])>
                {{ $day }}
                @if ($dayMarks !== [])
                    <span class="flex gap-0.5">
                        @foreach ($dayMarks as $mark)
                            <span class="size-2 rounded-full {{ $mark['class'] }}" aria-hidden="true"></span>
                        @endforeach
                    </span>
                    <span class="sr-only">{{ collect($dayMarks)->pluck('text')->unique()->join(' y ') }}</span>
                @endif
            </span>
        @endfor
    </div>
</div>
