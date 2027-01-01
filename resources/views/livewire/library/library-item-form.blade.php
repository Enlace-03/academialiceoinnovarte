@php
    $label = 'text-base font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium';
    $error = 'text-sm font-medium text-innov-red';
@endphp
<div>
<x-portal.modal :title="$itemUuid ? 'Editar recurso' : 'Subir recurso'" icon="cloud-upload" close="$wire.$parent.closeForm()" max-width="max-w-[760px]">
    <form wire:submit="save" class="flex flex-col gap-[18px]" novalidate
        x-data="{ uploading: false, failed: false, progress: 0 }"
        x-on:livewire-upload-start="uploading = true; failed = false; progress = 0"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-error="uploading = false; failed = true"
        x-on:livewire-upload-progress="progress = $event.detail.progress">

        <fieldset class="flex flex-col gap-1.5">
            <legend class="{{ $label }} mb-1.5">Tipo de recurso *</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($types as $key => $info)
                    @if (! $itemUuid || $key === $type)
                        <x-portal.option-chip type="radio" name="tipo-recurso" :value="$key" wire:model.live="type" :icon="$info['icon']">{{ $info['label'] }}</x-portal.option-chip>
                    @endif
                @endforeach
            </div>
            @error('type') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </fieldset>

        <div class="flex flex-col gap-1">
            @if ($usesFile)
                @if ($item?->original_filename && ! $upload)
                    <p class="text-sm font-medium break-words">Archivo actual: {{ $item->original_filename }}. Sube otro para reemplazarlo.</p>
                @endif
                <x-portal.dropzone id="recurso-archivo" :accept="$accept" :current="$upload?->getClientOriginalName()" wire:key="zona-{{ $type }}"
                    zone="flex min-h-[190px] flex-col items-center justify-center gap-2 px-4 py-5 text-center">
                    <x-portal.icon name="cloud-upload" class="size-9 text-innov-purple" />
                    <span class="text-xl font-extrabold">Arrastra aquí el archivo</span>
                    <span class="text-base font-medium">o búscalo en tu equipo</span>
                    <span class="rounded-[40px] bg-innov-title px-5 py-1.5 text-sm font-extrabold text-white">Seleccionar archivo</span>
                </x-portal.dropzone>
                <p x-show="uploading" x-cloak class="text-sm font-medium" role="status">Subiendo… <span x-text="progress + ' %'"></span></p>
                <p x-show="failed" x-cloak class="{{ $error }}" role="alert">No se pudo subir el archivo. Revisa su tamaño e inténtalo de nuevo.</p>
                @error('upload') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            @else
                <label for="recurso-url" class="{{ $label }}">{{ $type === 'video' ? 'Enlace de YouTube *' : 'Dirección del link *' }}</label>
                <input id="recurso-url" type="url" wire:model="url" maxlength="2000" placeholder="https://" class="{{ $field }}">
                @error('url') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            @endif
        </div>

        <div @class(['grid gap-3', 'sm:grid-cols-2' => ! $isStudent && ! $item?->isOfficial()])>
            <div class="flex flex-col gap-1">
                <label for="recurso-titulo" class="{{ $label }}">Título *</label>
                <input id="recurso-titulo" type="text" wire:model="title" maxlength="150" placeholder="Escribe el título" class="{{ $field }}">
                @error('title') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
            @if (! $isStudent && ! $item?->isOfficial())
                <div class="flex flex-col gap-1">
                    <label for="recurso-seccion" class="{{ $label }}">Sección *</label>
                    <select id="recurso-seccion" wire:model="section" class="{{ $field }}">
                        <option value="">Selecciona la sección</option>
                        @foreach ($sections as $key => $name)
                            <option value="{{ $key }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('section') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
            @endif
        </div>

        @if ($type === 'cancion')
            <div class="flex flex-col gap-1">
                <label for="recurso-interprete" class="{{ $label }}">Autor e intérprete</label>
                <input id="recurso-interprete" type="text" wire:model="performer" maxlength="150" class="{{ $field }}">
                @error('performer') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col gap-1">
                <label for="recurso-letra" class="{{ $label }}">Letra</label>
                <textarea id="recurso-letra" wire:model="lyrics" maxlength="5000" class="{{ $field }} h-[120px]"></textarea>
                @error('lyrics') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="flex flex-col gap-1">
            <label for="recurso-descripcion" class="{{ $label }}">Descripción</label>
            <textarea id="recurso-descripcion" wire:model="description" maxlength="1000" placeholder="Cuenta de qué trata el recurso" class="{{ $field }} h-[80px]"></textarea>
            @error('description') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>

        @if ($item?->section !== 'meta')
            <fieldset class="flex flex-col gap-1.5">
                <legend class="{{ $label }} mb-1.5">¿Quiénes pueden verlo? *</legend>
                <div class="flex flex-wrap gap-2">
                    <x-portal.option-chip wire:model="forTeachers">Docentes</x-portal.option-chip>
                    <x-portal.option-chip wire:model="forStudents">Estudiantes</x-portal.option-chip>
                    <x-portal.option-chip wire:model="forFamilies">Familias</x-portal.option-chip>
                </div>
                @error('audience') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </fieldset>
        @endif

        <p class="text-sm font-medium text-innov-muted">Sube solo material propio o que tengas permiso de compartir.@if ($isStudent) Un docente lo revisará antes de publicarlo.@endif</p>

        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="$wire.$parent.closeForm()" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button type="submit" size="md" x-bind:disabled="uploading" wire:loading.attr="disabled" wire:target="save" class="max-sm:min-h-11">
                {{ $itemUuid ? 'Guardar cambios' : 'Subir recurso' }}
            </x-portal.button>
        </div>
    </form>
</x-portal.modal>
</div>
