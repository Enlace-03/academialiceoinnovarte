@props(['item', 'viewer'])
@php $type = \App\Modules\Library\Support\LibraryPalette::TYPES[$item->type]; @endphp
<article class="flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4 sm:min-h-[90px] sm:flex-row sm:items-center sm:gap-4 sm:px-5">
    <span class="flex size-14 shrink-0 items-center justify-center rounded-[10px] {{ $type['soft'] }} {{ $type['text'] }}">
        <x-portal.icon :name="$type['icon']" class="size-6" />
    </span>
    <div class="min-w-0 flex-1">
        <h2 class="flex flex-wrap items-center gap-2 text-xl font-extrabold break-words">{{ $item->title }} <x-portal.library-status :item="$item" /></h2>
        <p class="text-base font-medium break-words">Subido por: {{ $item->authorLabel($viewer) }} · {{ $item->created_at->timezone('America/Bogota')->translatedFormat('j \d\e F \d\e Y') }}</p>
        @if ($item->status === \App\Modules\Library\Models\LibraryItem::REJECTED && $item->review_note)
            <p class="text-sm font-medium text-innov-red">{{ $item->review_note }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <x-portal.library-actions :item="$item" />
        <x-portal.button :href="route('portal.library.show', $item->uuid)" class="px-5 py-2 max-sm:min-h-11">{{ $type['open'] }}</x-portal.button>
    </div>
</article>
