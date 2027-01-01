{{-- Ciclos 1 y 2 ven estrellas; nunca la barra ni el número. --}}
@props(['student', 'percent'])
@if ($student->isInEarlyCycle())
    <x-progress-stars :percent="$percent" {{ $attributes }} />
@else
    <x-portal.progress-bar :percent="(int) round($percent)" {{ $attributes }} />
@endif
