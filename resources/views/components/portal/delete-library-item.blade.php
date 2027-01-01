@props(['item'])
<x-portal.modal title="¿Eliminar recurso?" icon="trash" icon-class="text-innov-red" close="$wire.cancelDelete()">
    <p class="text-base font-medium">
        @if ($item->isOfficial())
            El documento dejará de estar disponible para toda la institución. Esta acción no se puede deshacer.
        @else
            «{{ $item->title }}» dejará de estar en la biblioteca. Esta acción no se puede deshacer.
        @endif
    </p>
    <div class="flex flex-wrap justify-end gap-3">
        <x-portal.button variant="secondary" size="md" wire:click="cancelDelete" class="max-sm:min-h-11">Cancelar</x-portal.button>
        <x-portal.button variant="danger" size="md" wire:click="delete" wire:loading.attr="disabled" class="max-sm:min-h-11">Eliminar</x-portal.button>
    </div>
</x-portal.modal>
