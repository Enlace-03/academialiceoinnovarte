{{-- Selector de archivo con arrastrar y soltar. El input nunca sale del DOM: sin él, el aviso de
     "subida terminada" no llega al formulario. $current es el nombre del archivo ya elegido. --}}
@props(['id', 'model' => 'upload', 'accept', 'current' => null, 'discard' => 'discardFile', 'zone' => 'flex min-h-14 items-center justify-center gap-2 px-3.5 py-3 font-extrabold text-innov-purple'])
<div {{ $attributes->class('grid min-w-0') }}>
    <input id="{{ $id }}" type="file" wire:model="{{ $model }}" accept="{{ $accept }}" class="peer sr-only">
    @if ($current)
        <div class="flex min-w-0 items-center gap-3 rounded-[10px] border border-innov-purple bg-innov-purple-soft px-3.5 py-3">
            <x-portal.icon name="doc" class="size-6 text-innov-purple" />
            <span class="min-w-0 flex-1 truncate text-base font-medium">{{ $current }}</span>
            <button type="button" wire:click="{{ $discard }}" x-on:click="document.getElementById('{{ $id }}').value = ''"
                aria-label="Quitar archivo" class="text-2xl leading-none text-innov-muted hover:text-innov-ink">&times;</button>
        </div>
    @else
        <label for="{{ $id }}" x-data
            x-on:dragover.prevent="$el.classList.add('bg-innov-lilac')" x-on:dragleave="$el.classList.remove('bg-innov-lilac')"
            x-on:drop.prevent="$el.classList.remove('bg-innov-lilac'); const input = document.getElementById('{{ $id }}'); input.files = $event.dataTransfer.files; input.dispatchEvent(new Event('change', { bubbles: true }))"
            class="cursor-pointer rounded-[10px] border border-dashed border-innov-purple bg-innov-drop peer-focus-visible:outline-2 peer-focus-visible:outline-innov-purple {{ $zone }}">
            {{ $slot }}
        </label>
    @endif
</div>
