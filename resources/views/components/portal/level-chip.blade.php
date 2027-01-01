{{-- Nivel de rúbrica: texto y color, nunca un número. --}}
@props(['level' => null, 'empty' => 'Sin evaluar'])
@php
    $tones = [
        'inicio' => 'bg-red-100 text-red-700',
        'en_proceso' => 'bg-orange-100 text-orange-700',
        'logro_esperado' => 'bg-amber-100 text-amber-700',
        'logro_destacado' => 'bg-green-100 text-green-700',
    ];
@endphp
<span {{ $attributes->class(['inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium', $tones[$level?->key] ?? 'bg-gray-100 text-gray-500']) }}>{{ $level?->label ?? $empty }}</span>
