@props(['item', 'viewer'])
<article class="flex min-w-0 flex-col gap-2 rounded-[10px] border border-innov-ink bg-white p-3">
    <a href="{{ route('portal.library.show', $item->uuid) }}" wire:navigate class="block overflow-hidden rounded-[10px] bg-innov-purple-soft focus-visible:outline-2 focus-visible:outline-innov-purple">
        <img src="{{ route('library.file', $item->uuid) }}" alt="{{ $item->title }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
    </a>
    <h2 class="flex flex-wrap items-center gap-2 text-lg font-extrabold break-words">{{ $item->title }} <x-portal.library-status :item="$item" /></h2>
    <p class="text-sm font-medium break-words">Subido por: {{ $item->authorLabel($viewer) }}</p>
    <div class="mt-auto flex flex-wrap items-center justify-end gap-2">
        <x-portal.library-actions :item="$item" />
    </div>
</article>
