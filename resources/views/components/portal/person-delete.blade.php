{{-- Ventana roja de "Eliminar" (en realidad desactiva la cuenta). $slot: aviso extra opcional. --}}
@props(['title', 'user', 'detail' => null, 'confirm', 'close' => '$wire.close()'])
<x-portal.modal :title="$title" icon="trash" icon-class="text-innov-red" :close="$close">
    <div class="flex items-center gap-4 rounded-[10px] border border-innov-ink p-3">
        <x-portal.photo-tile :user="$user" class="size-14" />
        <div class="min-w-0">
            <p class="font-extrabold break-words">{{ $user->name }}</p>
            @if ($detail)
                <p class="text-sm font-medium">{{ $detail }}</p>
            @endif
        </div>
    </div>
    <p class="rounded-[10px] border border-innov-red bg-innov-red-soft px-4 py-3 text-sm font-medium">Su perfil dejará de aparecer y no podrá entrar. Su trabajo se conserva. Administración puede reactivar la cuenta.</p>
    {{ $slot }}
    <div class="flex flex-wrap justify-end gap-3">
        <x-portal.button variant="secondary" size="md" x-on:click="{{ $close }}" class="max-sm:min-h-11">Cancelar</x-portal.button>
        <x-portal.button variant="danger" size="md" wire:click="{{ $confirm }}" wire:loading.attr="disabled" class="max-sm:min-h-11">Sí, eliminar</x-portal.button>
    </div>
</x-portal.modal>
