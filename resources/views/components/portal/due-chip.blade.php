@props(['date'])
@php
    $days = (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay());
    $text = match (true) { $days < 0 => 'Ya venció', $days === 0 => 'Vence hoy', $days === 1 => 'Vence mañana', default => "Vence en {$days} días" };
@endphp
<span {{ $attributes->class(['w-fit rounded-[20px] px-3 py-0.5 text-sm font-extrabold', $days < 0 ? 'bg-innov-red-soft' : ($days <= 1 ? 'bg-innov-orange-soft' : 'bg-innov-yellow-chip')]) }}>{{ $text }}</span>
