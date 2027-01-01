<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Mi perfil</h1>

    @if ($saved)
        <p role="status" class="rounded-[10px] bg-innov-green-soft px-4 py-3 font-extrabold">Tu contraseña se actualizó.</p>
    @endif

    @if ($mustChange)
        <p role="status" class="rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 font-extrabold">Cambia tu contraseña temporal para continuar.</p>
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
        <x-portal.photo-dialog :user="$user" title="Cambiar foto" preview="Así se verá tu foto" drop="Arrastra aquí tu foto" />
    @endif
</div>
