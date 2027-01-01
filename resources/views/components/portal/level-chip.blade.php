{{-- Nivel de rúbrica: texto y color, nunca un número. --}}
@props(['level' => null, 'empty' => 'Sin evaluar'])
<span {{ $attributes->class(['inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-extrabold text-innov-ink', \App\Modules\Assessment\Support\LevelLook::ALL[$level?->key]['soft'] ?? 'bg-innov-line']) }}>{{ $level?->label ?? $empty }}</span>
