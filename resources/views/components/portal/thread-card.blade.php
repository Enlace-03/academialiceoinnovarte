{{-- Tarjeta de foro, mesa o publicación. $state = ['key' => ..., 'label' => ...] --}}
@props(['tone', 'icon', 'label', 'title', 'url', 'meta', 'state', 'count', 'action', 'cover' => null, 'description' => null, 'external' => null])
@php
    $boxes = ['lilac' => 'bg-innov-lilac text-innov-purple', 'blue' => 'bg-innov-blue-soft text-innov-ink', 'green' => 'bg-innov-green-soft text-innov-ink', 'orange' => 'bg-innov-orange-soft text-innov-ink'];
    $chips = ['open' => 'green', 'closing' => 'yellow', 'closed' => 'gray', 'cancelled' => 'red'];
@endphp
<article {{ $attributes->class('flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4') }}>
    <div class="flex gap-4">
        <div class="flex size-[88px] shrink-0 items-center justify-center overflow-hidden rounded-[10px] {{ $boxes[$tone] ?? $boxes['lilac'] }}">
            @if ($cover)
                <img src="{{ $cover }}" alt="" class="size-full object-cover" loading="lazy">
            @else
                <x-portal.icon :name="$icon" class="size-9" />
            @endif
        </div>
        <div class="flex min-w-0 flex-col gap-1">
            <x-portal.status-chip :tone="$tone">{{ $label }}</x-portal.status-chip>
            <h2 class="text-lg font-extrabold [overflow-wrap:anywhere]"><a href="{{ $url }}" wire:navigate class="hover:text-innov-purple">{{ $title }}</a></h2>
            @if ($description)
                <p class="line-clamp-2 text-sm font-medium [overflow-wrap:anywhere]">{{ $description }}</p>
            @endif
        </div>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="min-w-0 text-sm font-medium">{{ $meta }}</span>
        <x-portal.status-chip :tone="$chips[$state['key']] ?? 'gray'">{{ $state['label'] }}</x-portal.status-chip>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-innov-line pt-3">
        <span class="flex items-center gap-2 text-sm font-medium"><x-portal.icon name="chat" class="size-4 text-innov-purple" /> {{ $count }}</span>
        <div class="flex items-center gap-2">
            @if ($external)
                <x-portal.button :href="$external" :navigate="false" target="_blank" rel="noopener noreferrer" class="max-sm:min-h-11">{{ $action }}</x-portal.button>
            @elseif ($action)
                <x-portal.button :href="$url" class="max-sm:min-h-11">{{ $action }}</x-portal.button>
            @endif
            {{ $slot }}
        </div>
    </div>
</article>
