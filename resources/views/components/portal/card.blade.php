@props(['title', 'icon' => null, 'href' => null, 'navigate' => true])
<section {{ $attributes->class('flex min-w-0 flex-col gap-3.5 rounded-[10px] border border-innov-ink bg-white p-5') }}>
    <div class="flex items-center justify-between gap-2">
        <h2 class="flex items-center gap-2 text-xl font-extrabold">
            @if ($icon)
                <x-portal.icon :name="$icon" class="size-[22px] text-innov-purple" />
            @endif
            {{ $title }}
        </h2>
        @if ($href)
            <x-portal.button :href="$href" :navigate="$navigate" class="shrink-0" aria-label="Ver más: {{ $title }}">Ver más</x-portal.button>
        @endif
    </div>
    {{ $slot }}
</section>
