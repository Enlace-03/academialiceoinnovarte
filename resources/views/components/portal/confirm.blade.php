{{-- Ventana de confirmar. $confirm y $cancel son expresiones de Livewire. --}}
@props(['title', 'icon' => 'trash', 'subject', 'kind', 'message', 'confirm', 'cancel', 'confirmLabel', 'danger' => true, 'cancelLabel' => 'Cancelar'])
<x-portal.modal :title="$title" :icon="$icon" :icon-class="$danger ? 'text-innov-red' : 'text-innov-purple'" close="$wire.{{ $cancel }}()">
    <div class="rounded-[10px] border border-innov-ink px-4 py-3">
        <p class="font-extrabold [overflow-wrap:anywhere]">{{ $subject }}</p>
        <p class="text-sm font-medium">{{ $kind }}</p>
    </div>
    <p class="rounded-[10px] border px-4 py-3 text-base font-medium {{ $danger ? 'border-innov-red bg-innov-red-soft' : 'border-innov-purple bg-innov-purple-soft' }}">{{ $message }}</p>
    <div class="flex flex-wrap justify-end gap-3">
        <x-portal.button variant="secondary" size="md" wire:click="{{ $cancel }}" class="max-sm:min-h-11">{{ $cancelLabel }}</x-portal.button>
        <x-portal.button :variant="$danger ? 'danger' : 'primary'" size="md" wire:click="{{ $confirm }}" wire:loading.attr="disabled" class="max-sm:min-h-11">{{ $confirmLabel }}</x-portal.button>
    </div>
</x-portal.modal>
