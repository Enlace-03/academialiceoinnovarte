{{-- Botón para subir archivos, con arrastrar y soltar. $files: los elegidos (temporales de Livewire). --}}
@props(['id', 'model', 'accept', 'label', 'hint' => null, 'multiple' => false, 'files' => []])
<div {{ $attributes->class('flex min-w-0 flex-col gap-1') }}>
    <input id="{{ $id }}" type="file" wire:model="{{ $model }}" accept="{{ $accept }}" @if ($multiple) multiple @endif class="peer sr-only">
    <label for="{{ $id }}" x-data
        x-on:dragover.prevent="$el.classList.add('bg-innov-lilac')" x-on:dragleave="$el.classList.remove('bg-innov-lilac')"
        x-on:drop.prevent="$el.classList.remove('bg-innov-lilac'); const input = document.getElementById('{{ $id }}'); input.files = $event.dataTransfer.files; input.dispatchEvent(new Event('change', { bubbles: true }))"
        class="flex min-h-14 cursor-pointer flex-col items-center justify-center gap-0.5 rounded-[10px] border border-dashed border-innov-purple bg-innov-drop px-3 py-2 text-center transition-colors hover:border-solid hover:bg-innov-lilac peer-focus-visible:outline-2 peer-focus-visible:outline-innov-purple">
        <span class="flex items-center gap-2 text-sm font-extrabold text-innov-purple"><x-portal.icon name="cloud-upload" class="size-5" /> {{ $label }}</span>
        @if ($hint)
            <span class="text-xs font-medium text-innov-muted">{{ $hint }}</span>
        @endif
    </label>
    @foreach (array_filter(\Illuminate\Support\Arr::wrap($files)) as $file)
        <span class="truncate text-sm font-medium">✓ {{ $file->getClientOriginalName() }}</span>
    @endforeach
</div>
