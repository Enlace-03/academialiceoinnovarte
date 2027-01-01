{{-- Fila "Proyectivo — Grados 0, 1, 2" con el color del ciclo. --}}
@props(['cycle', 'grades', 'prefix' => ''])
<div {{ $attributes->class(['flex items-center justify-between gap-3 rounded-[5px] border px-3 py-1 font-extrabold', \App\Modules\Institution\Support\CyclePalette::get($cycle->order)]) }}>
    <span>{{ $cycle->name }}</span>
    <span class="text-innov-ink">{{ $prefix }}{{ $grades }}</span>
</div>
