@php
    use App\Modules\Identity\Models\ParentStudent;
    use App\Modules\Identity\Support\AuthorizationSummary;

    $label = 'text-base font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium';
    $error = 'text-sm font-medium text-innov-red';
@endphp
<div>
    @if ($access !== [])
        <x-portal.access-window :accounts="$access" close="$wire.close()" :notices="$notices" />
    @elseif ($open)
        <x-portal.modal :title="$uuid ? 'Editar estudiante' : 'Agregar estudiante'" icon="user" close="$wire.close()" max-width="max-w-[720px]">
            <form x-data="photoCrop" x-on:submit.prevent="image ? upload('save') : $wire.save()" class="flex flex-col gap-[18px]" novalidate>
                <div class="flex flex-col gap-1">
                    <label for="estudiante-nombre" class="{{ $label }}">Nombre completo *</label>
                    <input id="estudiante-nombre" type="text" wire:model="name" maxlength="150" class="{{ $field }}">
                    @error('name') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="estudiante-documento" class="{{ $label }}">Documento de identidad{{ $uuid === null ? ' *' : '' }}</label>
                    <input id="estudiante-documento" type="text" wire:model="document" maxlength="30" autocomplete="off" class="{{ $field }}">
                    <p class="text-sm text-innov-muted">Es el usuario del estudiante y su primera contraseña.</p>
                    @error('document') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <label for="estudiante-grado" class="{{ $label }}">Grado *</label>
                        <select id="estudiante-grado" wire:model.live="gradeId" class="{{ $field }}">
                            <option value="">Escoge el grado</option>
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                            @endforeach
                        </select>
                        @error('gradeId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                        @if ($cycleChange)
                            <p class="text-sm font-extrabold text-innov-orange" role="status">Cambia de ciclo: verá los proyectos del nuevo ciclo.</p>
                        @endif
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="estudiante-correo" class="{{ $label }}">Correo del estudiante (opcional)</label>
                        <input id="estudiante-correo" type="email" wire:model="email" @readonly($uuid !== null) class="{{ $field }} read-only:bg-innov-bg">
                        @error('email') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset class="flex flex-col gap-3 rounded-[10px] border border-innov-line p-4">
                    <legend class="{{ $label }} px-1">Acudiente</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-1">
                            <label for="acudiente-nombre" class="{{ $label }}">Nombre *</label>
                            <input id="acudiente-nombre" type="text" wire:model="guardianName" maxlength="150" class="{{ $field }}">
                            @error('guardianName') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                            @if ($siblings !== '')
                                <p class="text-sm text-innov-muted">También cambiará en el perfil de {{ $siblings }}.</p>
                            @endif
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="acudiente-parentesco" class="{{ $label }}">Parentesco *</label>
                            <select id="acudiente-parentesco" wire:model="relationship" class="{{ $field }}">
                                <option value="">Escoge</option>
                                @foreach (ParentStudent::RELATIONSHIP_OPTIONS as $key => $text)
                                    <option value="{{ $key }}">{{ $text }}</option>
                                @endforeach
                            </select>
                            @error('relationship') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="acudiente-correo" class="{{ $label }}">Correo *</label>
                        <input id="acudiente-correo" type="email" wire:model="guardianEmail" @readonly($hasGuardian) class="{{ $field }} read-only:bg-innov-bg">
                        @error('guardianEmail') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                        @unless ($hasGuardian)
                            <p class="text-sm text-innov-muted">A este correo llegan las contraseñas.</p>
                        @endunless
                    </div>
                </fieldset>

                <fieldset class="flex flex-col gap-2">
                    <legend class="{{ $label }} mb-1.5">Autorizaciones del acudiente</legend>
                    @foreach (AuthorizationSummary::LABELS as $type => $text)
                        <label class="flex min-h-11 items-center gap-2 font-medium sm:min-h-0">
                            <input type="checkbox" wire:model="authorizations.{{ $type }}" @disabled($type === 'datos' && $hasConsent) class="size-5 accent-innov-purple">
                            {{ $text }}{{ $type === 'datos' ? ' *' : '' }}
                        </label>
                    @endforeach
                    @error('authorizations') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </fieldset>

                <x-portal.photo-field id="estudiante-foto" label='Foto (necesita "Uso de imagen")' />

                <div class="flex flex-wrap justify-end gap-3">
                    <x-portal.button variant="secondary" size="md" x-on:click="$wire.close()" class="max-sm:min-h-11">Cancelar</x-portal.button>
                    <x-portal.button type="submit" size="md" wire:loading.attr="disabled" wire:target="save, photo" x-bind:disabled="busy" class="max-sm:min-h-11">Guardar</x-portal.button>
                </div>
            </form>
        </x-portal.modal>
    @endif
</div>
