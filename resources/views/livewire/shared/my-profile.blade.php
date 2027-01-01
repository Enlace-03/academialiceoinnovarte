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

    @if ($notice)
        <p role="status" class="rounded-[10px] bg-innov-green-soft px-4 py-3 font-extrabold">{{ $notice }}</p>
    @endif

    @if (! $delivered && ! $mustChange && $user->hasRole('teacher'))
        <x-portal.card title="Mi perfil de docente">
            <form wire:submit="saveTeacherProfile" class="flex flex-col gap-3" novalidate>
                <label for="mi-titulo" class="font-extrabold">Título</label>
                <input id="mi-titulo" type="text" wire:model="title" maxlength="150" class="rounded-[10px] border border-innov-muted px-3.5 py-2">
                @error('title') <p class="text-sm text-innov-red" role="alert">{{ $message }}</p> @enderror
                <label for="mi-descripcion" class="font-extrabold">Descripción</label>
                <textarea id="mi-descripcion" wire:model="bio" rows="3" maxlength="1000" class="rounded-[10px] border border-innov-muted px-3.5 py-2"></textarea>
                @error('bio') <p class="text-sm text-innov-red" role="alert">{{ $message }}</p> @enderror
                <x-portal.button type="submit" size="md" class="max-sm:min-h-11">Guardar perfil</x-portal.button>
            </form>
        </x-portal.card>

        <div id="autorizaciones">
            <x-portal.card title="Mis autorizaciones">
                <form wire:submit="saveAuthorizations" class="flex flex-col gap-4">
                    @foreach (config('legal.teacher_authorizations') as $type => $text)
                        @php $answered = \App\Modules\Identity\Models\DataAuthorization::current($user, $user)[$type] ?? null; @endphp
                        <fieldset class="flex flex-col gap-2">
                            <legend class="font-extrabold">{{ \App\Modules\Identity\Support\AuthorizationSummary::LABELS[$type] }}</legend>
                            <p class="font-medium">{{ $text }}</p>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($type === 'datos' && $answered?->granted)
                                    <x-portal.status-chip tone="green">Autorizado</x-portal.status-chip>
                                    <span class="text-sm text-innov-muted">Para retirarla, habla con rectoría.</span>
                                @else
                                    <x-portal.option-chip type="radio" name="aut-{{ $type }}" value="si" wire:model="authorizations.{{ $type }}">Autorizo</x-portal.option-chip>
                                    <x-portal.option-chip type="radio" name="aut-{{ $type }}" value="no" wire:model="authorizations.{{ $type }}">No autorizo</x-portal.option-chip>
                                @endif
                            </div>
                            @if ($answered)
                                <p class="text-sm text-innov-muted">Última respuesta: {{ $answered->created_at->format('d/m/Y') }}</p>
                            @endif
                        </fieldset>
                    @endforeach
                    @error('authorizations') <p class="text-sm text-innov-red" role="alert">{{ $message }}</p> @enderror
                    <x-portal.button type="submit" size="md" class="max-sm:min-h-11">Guardar autorizaciones</x-portal.button>
                </form>
            </x-portal.card>
        </div>
    @endif

    @if (! $delivered && $dialog === 'clave')
        <x-portal.modal title="Cambiar contraseña" close="$wire.close()" :closable="! $mustChange">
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
                    @if ($mustChange)
                        <x-portal.button variant="secondary" size="md" type="submit" form="salir">Cerrar sesión</x-portal.button>
                    @else
                        <x-portal.button variant="secondary" size="md" wire:click="close">Cancelar</x-portal.button>
                    @endif
                    <x-portal.button type="submit" size="md" wire:loading.attr="disabled">Guardar contraseña</x-portal.button>
                </div>
            </form>
            @if ($mustChange)
                <p class="text-sm font-extrabold">Cambia tu contraseña temporal para continuar.</p>
                <form id="salir" method="POST" action="{{ route('logout') }}">@csrf</form>
            @endif
        </x-portal.modal>
    @endif

    @if (! $delivered && $canPhoto && $dialog === 'foto')
        <x-portal.photo-dialog :user="$user" title="Cambiar foto" preview="Así se verá tu foto" drop="Arrastra aquí tu foto" />
    @endif
</div>
