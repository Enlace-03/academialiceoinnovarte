{{-- $filters: [valor => texto]; llama showOnly(valor). --}}
@props(['filters', 'current', 'method' => 'showOnly'])
<div {{ $attributes->class('flex flex-wrap gap-3') }} role="group" aria-label="Filtro">
    @foreach ($filters as $key => $text)
        <button type="button" wire:click="{{ $method }}('{{ $key }}')" aria-pressed="{{ $current === $key ? 'true' : 'false' }}"
            class="min-h-11 cursor-pointer rounded-[40px] border border-innov-title px-4 py-1 text-sm font-extrabold text-innov-title aria-pressed:bg-innov-title aria-pressed:text-white sm:min-h-0">{{ $text }}</button>
    @endforeach
</div>
