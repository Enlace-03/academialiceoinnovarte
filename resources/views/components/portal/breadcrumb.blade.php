{{-- $items: [texto => url]; $current es la página actual. --}}
@props(['items' => [], 'current'])
<nav aria-label="Ruta" {{ $attributes }}>
    <ol class="flex flex-wrap items-center gap-x-2 text-xl font-extrabold">
        @foreach ($items as $label => $url)
            <li class="flex items-center gap-2">
                <a href="{{ $url }}" wire:navigate class="text-innov-muted hover:text-innov-purple">{{ $label }}</a>
                <span aria-hidden="true" class="text-innov-muted">&rsaquo;</span>
            </li>
        @endforeach
        <li aria-current="page" class="min-w-0 break-words text-innov-purple">{{ $current }}</li>
    </ol>
</nav>
