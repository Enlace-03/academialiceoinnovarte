{{--
    Botón de rol de "Misión y visión". $icon y $chevron son archivos de
    images/innovartec; el color de fondo y texto llega por class.
--}}
@props(['icon', 'chevron', 'href'])

<a href="{{ $href }}" {{ $attributes->class('flex h-[86px] items-center justify-center gap-2.5 rounded-[20px] p-2.5 text-[22px] font-bold leading-6 drop-shadow-[4px_4px_2px_rgba(0,0,0,0.25)] transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-purple') }}>
    <img src="{{ asset('images/innovartec/'.$icon) }}" alt="" class="shrink-0">
    <span>{{ $slot }}</span>
    <img src="{{ asset('images/innovartec/'.$chevron) }}" alt="" class="shrink-0">
</a>
