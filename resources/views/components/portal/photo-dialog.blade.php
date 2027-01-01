{{--
    Ventana para recortar y subir una foto. Acercar y mover se hace en el
    navegador: se sube solo el recorte cuadrado a la propiedad 'photo' del
    componente y se llama a savePhoto(). Requiere también removePhoto() y close().
    $side: vista previa junto al control de acercar.
--}}
@props(['user', 'title', 'preview', 'drop', 'side' => false])
<x-portal.modal :title="$title" icon="image" close="$wire.close()" :max-width="$side ? 'max-w-[640px]' : 'max-w-[560px]'">
    <div class="flex flex-col items-center gap-[18px]" x-data="{
            image: null, zoom: 1, x: 0, y: 0, drag: null, busy: false, failed: false,
            load(file) {
                if (! file || ! file.type.startsWith('image/')) return
                const img = new Image()
                img.onload = () => { this.image = img; this.zoom = 1; this.x = 0; this.y = 0; this.draw() }
                img.src = URL.createObjectURL(file)
            },
            draw() {
                const c = this.$refs.canvas, i = this.image
                if (! i) return
                const scale = Math.max(c.width / i.width, c.height / i.height) * this.zoom
                const w = i.width * scale, h = i.height * scale
                this.x = Math.min(Math.max(this.x, (c.width - w) / 2), (w - c.width) / 2)
                this.y = Math.min(Math.max(this.y, (c.height - h) / 2), (h - c.height) / 2)
                const ctx = c.getContext('2d')
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height)
                ctx.drawImage(i, (c.width - w) / 2 + this.x, (c.height - h) / 2 + this.y, w, h)
            },
            move(e) {
                if (! this.drag) return
                const ratio = this.$refs.canvas.width / this.$refs.canvas.clientWidth
                this.x += (e.clientX - this.drag.x) * ratio; this.y += (e.clientY - this.drag.y) * ratio
                this.drag = { x: e.clientX, y: e.clientY }; this.draw()
            },
            save() {
                this.busy = true; this.failed = false
                this.$refs.canvas.toBlob(blob => $wire.upload('photo', new File([blob], 'foto.jpg', { type: 'image/jpeg' }),
                    () => $wire.savePhoto().finally(() => this.busy = false),
                    () => { this.busy = false; this.failed = true }), 'image/jpeg', 0.9)
            },
        }">
        <div x-show="image" x-cloak @class(['flex w-full flex-col items-center gap-[18px]', 'sm:flex-row' => $side])>
            <canvas x-ref="canvas" width="600" height="600" aria-label="Vista previa de la foto"
                @class(['shrink-0 cursor-move touch-none rounded-full border border-innov-line', 'size-[148px]' => $side, 'size-60' => ! $side])
                x-on:pointerdown="drag = { x: $event.clientX, y: $event.clientY }; $el.setPointerCapture($event.pointerId)"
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
            <x-portal.button size="md" x-on:click="save()" x-bind:disabled="! image || busy">Guardar foto</x-portal.button>
        </div>
    </div>
</x-portal.modal>
