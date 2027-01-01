@props(['sections'])
<nav aria-label="Menú principal" class="flex flex-col gap-5 px-[15px] py-6 text-base xl:text-xl font-bold">
    @php $onHome = request()->routeIs('portal.home'); @endphp
    <a href="{{ route('portal.home') }}" wire:navigate @if ($onHome) aria-current="page" @endif
        @class(['flex items-center justify-center gap-2.5 rounded-[5px] py-1.5 hover:bg-innov-lilac', 'bg-innov-lilac text-innov-purple' => $onHome])>
        <x-portal.icon name="home" class="size-[22px]" /> Escritorio
    </a>

    @foreach ($sections as $section)
        <div x-data="{ open: true }" class="flex flex-col gap-1.5">
            @if ($section['title'])
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-expanded="true" class="flex items-center justify-between gap-2 pl-2.5 text-left">
                    <span>{{ $section['title'] }}</span>
                    <x-portal.icon name="arrow" class="size-4 transition-transform" x-bind:class="open || '-rotate-90'" />
                </button>
            @endif
            <ul x-show="open" class="relative flex flex-col gap-1">
                @unless ($section['loose'])
                    <span aria-hidden="true" class="absolute top-4 bottom-4 left-[14px] w-px bg-innov-purple"></span>
                @endunless
                @foreach ($section['items'] as $item)
                    <li>
                        <a href="{{ $item['url'] }}" @if ($item['navigate']) wire:navigate @endif @if ($item['active']) aria-current="page" @endif
                            @class(['relative flex items-center gap-2 rounded-[5px] py-0.5 pl-2.5 hover:bg-innov-lilac hover:text-innov-purple', 'bg-innov-lilac text-innov-purple' => $item['active'], 'text-innov-muted' => ! $item['active'] && ! $section['loose']])>
                            @unless ($section['loose'])
                                <span aria-hidden="true" class="size-[9px] shrink-0 rounded-full bg-innov-purple"></span>
                            @endunless
                            <x-portal.icon :name="$item['icon']" class="size-[22px]" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
