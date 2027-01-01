{{--
    Foto dentro de un formulario, con vista previa y recorte. El <form> que lo
    contiene declara x-data="photoCrop" y al enviar sube el recorte:
    x-on:submit.prevent="image ? upload('save') : $wire.save()".
--}}
@props(['id', 'label'])
<div class="flex flex-col gap-2">
    <label for="{{ $id }}" class="text-base font-extrabold">{{ $label }}</label>
    <input id="{{ $id }}" type="file" accept="image/jpeg,image/png,image/webp" x-on:change="load($event.target.files[0])"
        class="w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium">
    <div wire:ignore>
        <div x-show="image" x-cloak class="flex flex-col items-center gap-3 sm:flex-row">
            <canvas x-ref="canvas" width="600" height="600" aria-label="Vista previa de la foto"
                class="size-40 shrink-0 cursor-move touch-none rounded-full border border-innov-line"
                x-on:pointerdown="start($event)" x-on:pointermove="move($event)" x-on:pointerup="drag = null"></canvas>
            <label class="w-full text-sm font-medium">
                Arrastra la foto para acomodarla y usa el control para acercarla.
                <input type="range" min="1" max="4" step="0.01" x-model.number="zoom" x-on:input="draw()" class="w-full max-w-[300px] accent-innov-purple">
            </label>
        </div>
    </div>
    <p x-show="busy" x-cloak class="text-sm text-innov-muted">Guardando foto…</p>
    <p x-show="unreadable" x-cloak role="alert" class="text-sm font-medium text-innov-red">No se pudo leer esa imagen. Usa una foto JPG, PNG o WEBP.</p>
    <p x-show="failed" x-cloak role="alert" class="text-sm font-medium text-innov-red">No se pudo subir la foto. Inténtalo de nuevo.</p>
    @error('photo') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
</div>
