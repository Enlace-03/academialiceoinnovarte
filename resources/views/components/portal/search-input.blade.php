{{-- $model: propiedad de Livewire. --}}
@props(['model' => 'q', 'label'])
<label {{ $attributes->class('flex min-h-12 w-full items-center gap-3 rounded-[10px] border border-innov-muted bg-white px-5 focus-within:outline-2 focus-within:outline-innov-purple') }}>
    <x-portal.icon name="search" class="size-[18px] text-innov-muted" />
    <span class="sr-only">{{ $label }}</span>
    <input type="search" wire:model.live.debounce.400ms="{{ $model }}" placeholder="{{ $label }}" maxlength="100"
        class="min-w-0 flex-1 bg-transparent py-2 text-lg font-extrabold outline-none placeholder:text-innov-muted">
</label>
