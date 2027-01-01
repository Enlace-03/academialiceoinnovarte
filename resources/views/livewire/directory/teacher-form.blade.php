@php
    $label = 'text-base font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium';
    $error = 'text-sm font-medium text-innov-red';
@endphp
<div>
    @if ($access !== null)
        <x-portal.access-window :accounts="[$access]" close="$wire.close()" :notices="array_filter([$photoWarning])" />
    @elseif ($open)
        <x-portal.modal :title="$uuid ? 'Editar docente' : 'Agregar docente'" icon="teacher" close="$wire.close()" max-width="max-w-[720px]">
            <form wire:submit="save" class="flex flex-col gap-[18px]" novalidate>
                <div class="flex flex-col gap-1">
                    <label for="docente-nombre" class="{{ $label }}">Nombre completo *</label>
                    <input id="docente-nombre" type="text" wire:model="name" maxlength="150" class="{{ $field }}">
                    @error('name') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <label for="docente-titulo" class="{{ $label }}">Título</label>
                        <input id="docente-titulo" type="text" wire:model="title" maxlength="150" placeholder="Licenciatura, maestría…" class="{{ $field }}">
                        @error('title') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="docente-correo" class="{{ $label }}">Correo *</label>
                        <input id="docente-correo" type="email" wire:model="email" @readonly($uuid !== null) class="{{ $field }} read-only:bg-innov-bg">
                        @error('email') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="docente-campo" class="{{ $label }}">Campo de pensamiento</label>
                    <select id="docente-campo" wire:model="thinkingFieldId" class="{{ $field }}">
                        <option value="">Sin registrar</option>
                        @foreach ($fields as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="{{ $label }} mb-1.5">Grados a cargo *</legend>
                    <x-portal.grade-picker :cycles="$cycles" :selected="$gradeIds" />
                    @error('gradeIds') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </fieldset>

                <div class="flex flex-col gap-1">
                    <label for="docente-director" class="{{ $label }}">Director de grupo</label>
                    <select id="docente-director" wire:model="directorGradeId" class="{{ $field }}">
                        <option value="">No dirige ningún grado</option>
                        @foreach ($cycles->flatMap->schoolGrades as $grade)
                            <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                        @endforeach
                    </select>
                    @error('directorGradeId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="docente-descripcion" class="{{ $label }}">Descripción</label>
                    <textarea id="docente-descripcion" wire:model="bio" rows="3" maxlength="1000" class="{{ $field }}"></textarea>
                    @error('bio') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>

                @if ($canGrantRubrics)
                    <label class="flex min-h-11 items-center gap-3 text-base font-medium">
                        <input type="checkbox" wire:model="canChangeOthersRubrics" class="size-5 shrink-0 accent-innov-purple">
                        Puede cambiar rúbricas de otros docentes
                    </label>
                @endif

                <div class="flex flex-col gap-1">
                    <label for="docente-foto" class="{{ $label }}">Foto</label>
                    <input id="docente-foto" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="{{ $field }}">
                    <p wire:loading wire:target="photo" class="text-sm text-innov-muted">Subiendo foto…</p>
                    @error('photo') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap justify-end gap-3">
                    <x-portal.button variant="secondary" size="md" x-on:click="$wire.close()" class="max-sm:min-h-11">Cancelar</x-portal.button>
                    <x-portal.button type="submit" size="md" wire:loading.attr="disabled" wire:target="save, photo" class="max-sm:min-h-11">Guardar</x-portal.button>
                </div>
            </form>
        </x-portal.modal>
    @endif
</div>
