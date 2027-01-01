<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Mi perfil</h1>

    @if ($saved)
        <p role="status" class="rounded-[10px] bg-innov-green-soft px-4 py-3 font-extrabold">Tu contraseña se actualizó.</p>
    @endif

    <section class="flex flex-wrap items-center gap-5 rounded-[10px] border border-innov-ink bg-white p-5">
        <x-portal.avatar :user="$user" class="size-24 text-4xl" />
        <div class="min-w-0 flex-1">
            <p class="text-2xl font-extrabold">{{ $user->name }}</p>
            <p class="font-medium text-innov-muted">{{ $role }}</p>
        </div>
        @unless ($delivered)
            <div class="flex flex-wrap gap-3">
                @if ($canPhoto)
                    <x-portal.button size="md" wire:click="open('foto')">Cambiar foto</x-portal.button>
                @endif
                <x-portal.button size="md" variant="secondary" wire:click="open('clave')">Cambiar contraseña</x-portal.button>
            </div>
        @endunless
    </section>

    <x-portal.card title="Datos personales">
        <dl class="grid gap-3 sm:grid-cols-2">
            <div><dt class="font-extrabold">Nombre completo</dt><dd>{{ $user->name }}</dd></div>
            @if ($user->hasRole('student'))
                <div><dt class="font-extrabold">Grado y ciclo</dt><dd>{{ collect([$user->schoolGrade?->name, $user->schoolGrade?->cycle?->name])->filter()->join(' · ') ?: 'Sin asignar' }}</dd></div>
            @endif
            @foreach ($user->children as $child)
                <div><dt class="font-extrabold">{{ ucfirst((string) $child->pivot->relationship) }} de</dt><dd>{{ $child->name }}</dd></div>
            @endforeach
        </dl>
        <p class="text-sm text-innov-muted">Si algún dato no es correcto, avísale a la administración del colegio.</p>
    </x-portal.card>

    @if (! $delivered && $dialog === 'clave')
        <x-portal.modal title="Cambiar contraseña" close="$wire.close()">
            <form wire:submit="changePassword" class="flex flex-col gap-[18px]">
                @foreach ([
                    'currentPassword' => ['Contraseña actual *', 'Escribe tu contraseña actual', 'current-password'],
                    'newPassword' => ['Contraseña nueva *', 'Escribe la contraseña nueva', 'new-password'],
                    'newPassword_confirmation' => ['Confirma la contraseña nueva *', 'Escríbela otra vez', 'new-password'],
                ] as $field => [$label, $placeholder, $autocomplete])
                    <div x-data="{ show: false }">
                        <label for="{{ $field }}" class="mb-1 block font-extrabold">{{ $label }}</label>
                        <div class="flex items-center gap-2 rounded-[10px] border border-innov-muted px-3.5 py-2">
                            <input id="{{ $field }}" type="password" x-bind:type="show ? 'text' : 'password'" wire:model="{{ $field }}"
                                placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" class="min-w-0 flex-1 bg-transparent outline-none">
                            <button type="button" x-on:click="show = ! show" x-bind:aria-pressed="show" aria-label="Ver contraseña">
                                <img x-bind:src="show ? '{{ asset('images/innovartec/icon-ojo-cerrado.svg') }}' : '{{ asset('images/innovartec/icon-ojo.svg') }}'" src="{{ asset('images/innovartec/icon-ojo.svg') }}" alt="" class="size-5">
                            </button>
                        </div>
                        @error($field)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
                <p class="text-sm text-innov-muted">Usa al menos 8 caracteres, con letras y números.</p>
                <div class="flex flex-wrap justify-end gap-3">
                    <x-portal.button variant="secondary" size="md" wire:click="close">Cancelar</x-portal.button>
                    <x-portal.button type="submit" size="md" wire:loading.attr="disabled">Guardar contraseña</x-portal.button>
                </div>
            </form>
        </x-portal.modal>
    @endif

    @if (! $delivered && $canPhoto && $dialog === 'foto')
        <x-portal.modal title="Cambiar foto" close="$wire.close()">
            {{-- Acercar y mover se hace en el navegador: se sube solo el recorte cuadrado. --}}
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
                <p class="font-extrabold" x-show="image">Así se verá tu foto</p>
                <canvas x-ref="canvas" width="600" height="600" x-show="image" x-cloak aria-label="Vista previa de la foto"
                    class="size-60 cursor-move touch-none rounded-full border border-innov-line"
                    x-on:pointerdown="drag = { x: $event.clientX, y: $event.clientY }; $el.setPointerCapture($event.pointerId)"
                    x-on:pointermove="move($event)" x-on:pointerup="drag = null"></canvas>
                <label x-show="image" x-cloak class="w-full text-sm font-medium">
                    Acerca o aleja la foto para acomodarla dentro del círculo
                    <input type="range" min="1" max="4" step="0.01" x-model.number="zoom" x-on:input="draw()" class="w-full accent-innov-purple">
                </label>

                <label class="flex w-full cursor-pointer flex-col items-center gap-1 rounded-[10px] border-2 border-dashed border-innov-purple bg-innov-bg px-4 py-5 text-center focus-within:outline-2"
                    x-on:dragover.prevent x-on:drop.prevent="load($event.dataTransfer.files[0])">
                    <span class="font-extrabold">Arrastra aquí tu foto</span>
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
                        <button type="button" wire:click="removePhoto" class="mr-auto text-sm font-extrabold text-red-600 hover:underline">Quitar foto</button>
                    @endif
                    <x-portal.button variant="secondary" size="md" wire:click="close">Cancelar</x-portal.button>
                    <x-portal.button size="md" x-on:click="save()" x-bind:disabled="! image || busy">Guardar foto</x-portal.button>
                </div>
            </div>
        </x-portal.modal>
    @endif
</div>
