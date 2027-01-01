{{-- Enlaces lila de las tarjetas de escritorio. $links: [texto => url]. --}}
@props(['links', 'columns' => 'sm:grid-cols-2'])
<div {{ $attributes->class(['grid gap-2.5', $columns]) }}>
    @foreach ($links as $label => $url)
        <a href="{{ $url }}" wire:navigate class="flex min-h-11 items-center rounded-[5px] bg-innov-bg px-3.5 py-2 font-extrabold text-innov-purple hover:bg-innov-lilac">{{ $label }}</a>
    @endforeach
</div>
