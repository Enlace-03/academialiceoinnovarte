{{-- Editar y eliminar, solo si la Policy lo permite. Lo escucha el componente con EditsLibraryItems. --}}
@props(['item', 'full' => false])
@can('update', $item)
    <x-portal.button variant="secondary" :size="$full ? 'md' : 'sm'" wire:click="{{ $item->isOfficial() ? 'replace' : 'edit' }}('{{ $item->uuid }}')" class="gap-1.5 max-sm:min-h-11" aria-label="{{ $item->isOfficial() ? 'Reemplazar' : 'Editar' }} {{ $item->title }}">
        <x-portal.icon name="pencil" class="size-4" /> {{ $item->isOfficial() ? 'Reemplazar' : 'Editar' }}
    </x-portal.button>
@endcan
@can('delete', $item)
    <button type="button" wire:click="askDelete('{{ $item->uuid }}')" aria-label="Eliminar {{ $item->title }}"
        class="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full border border-innov-red text-innov-red hover:bg-innov-red-soft sm:size-8">
        <x-portal.icon name="trash" class="size-4" />
    </button>
@endcan
