@if ($toDelete)
    <x-portal.modal title="Eliminar rúbrica" icon="trash" icon-class="text-innov-red" close="$wire.close()">
        <p class="font-extrabold break-words">{{ $toDelete->name }}</p>
        <p class="rounded-[10px] border border-innov-red bg-innov-red-soft px-4 py-3 text-sm font-medium">Dejará de aparecer para proyectos nuevos. Donde ya se usa, se puede seguir evaluando con ella.</p>
        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="$wire.close()" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button variant="danger" size="md" wire:click="delete" wire:loading.attr="disabled" class="max-sm:min-h-11">Sí, eliminar</x-portal.button>
        </div>
    </x-portal.modal>
@endif
