{{--
    Ventana para recortar y subir una foto. Acercar y mover se hace en el
    navegador: se sube solo el recorte cuadrado a la propiedad 'photo' del
    componente y se llama a savePhoto(). Requiere también removePhoto() y close().
    $side: vista previa junto al control de acercar.
--}}
@props(['user', 'title', 'preview', 'drop', 'side' => false])
<x-portal.modal :title="$title" icon="image" close="$wire.close()" :max-width="$side ? 'max-w-[640px]' : 'max-w-[560px]'">
    <div class="flex flex-col items-center gap-[18px]" x-data="photoCrop">
        <div x-show="image" x-cloak @class(['flex w-full flex-col items-center gap-[18px]', 'sm:flex-row' => $side])>
            <canvas x-ref="canvas" width="600" height="600" aria-label="Vista previa de la foto"
                @class(['shrink-0 cursor-move touch-none rounded-full border border-innov-line', 'size-[148px]' => $side, 'size-60' => ! $side])
                x-on:pointerdown="start($event)"
                x-on:pointermove="move($event)" x-on:pointerup="drag = null"></canvas>
            <div class="flex w-full min-w-0 flex-col gap-2">
                <p class="text-xl font-extrabold">{{ $preview }}</p>
                <label class="text-base font-medium">
                    Acerca o aleja la foto para acomodarla dentro del círculo.
                    <input type="range" min="1" max="4" step="0.01" x-model.number="zoom" x-on:input="draw()" class="w-full max-w-[300px] accent-innov-purple">
                </label>
            </div>
        </div>

        <label class="flex w-full cursor-pointer flex-col items-center gap-1 rounded-[10px] border-2 border-dashed border-innov-purple bg-innov-drop px-4 py-7 text-center focus-within:outline-2"
            x-on:dragover.prevent x-on:drop.prevent="load($event.dataTransfer.files[0])">
            <x-portal.icon name="upload" class="size-11 text-innov-purple" />
            <span class="text-xl font-extrabold">{{ $drop }}</span>
            <span class="text-sm font-medium">o búscala en tu equipo. Puede ser JPG, PNG o WEBP.</span>
            <span class="mt-2 rounded-[40px] bg-innov-title px-3.5 py-1.5 text-xs font-extrabold text-white">Seleccionar foto</span>
            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="load($event.target.files[0])">
        </label>

        <p x-show="failed" x-cloak role="alert" class="text-sm text-red-600">No se pudo subir la foto. Revisa tu conexión e inténtalo de nuevo.</p>
        @error('photo')
            <p class="text-sm text-red-600">{{ $message }}</p>
        @enderror

        <div class="flex w-full flex-wrap justify-end gap-3">
            @if ($user->hasPhoto())
                <button type="button" wire:click="removePhoto" class="mr-auto inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-[40px] border border-innov-red px-4 py-2 text-sm font-extrabold text-innov-red"><x-portal.icon name="trash" class="size-4" />Quitar foto</button>
            @endif
            <x-portal.button variant="secondary" size="md" wire:click="close">Cancelar</x-portal.button>
            <x-portal.button size="md" x-on:click="upload('savePhoto')" x-bind:disabled="! image || busy">Guardar foto</x-portal.button>
        </div>
    </div>
</x-portal.modal>
