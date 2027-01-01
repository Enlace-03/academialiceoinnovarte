{{-- Chip de estado. El texto siempre dice el estado: el color solo acompaña. --}}
@props(['tone' => 'gray'])
@php
    $tones = [
        'gray' => 'bg-innov-line',
        'lilac' => 'bg-innov-lilac',
        'green' => 'bg-innov-green-soft',
        'orange' => 'bg-innov-orange-soft',
        'yellow' => 'bg-innov-yellow-chip',
        'red' => 'bg-innov-red-soft',
        'blue' => 'bg-innov-blue-soft',
    ];
@endphp
<span {{ $attributes->class(['w-fit max-w-full shrink-0 rounded-[20px] px-3 py-0.5 text-sm font-extrabold text-innov-ink', $tones[$tone] ?? $tones['gray']]) }}>{{ $slot }}</span>
