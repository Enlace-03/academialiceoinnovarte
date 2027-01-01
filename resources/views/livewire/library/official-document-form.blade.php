@php
    $label = 'text-base font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium';
    $error = 'text-sm font-medium text-innov-red';
    $sectionName = ['institucional' => 'Documentos institucionales', 'pedagogico' => 'Documentos pedagógicos', 'abp' => 'ABP', 'taller' => 'Talleres de tiempo libre', 'catedra' => 'Cátedra de desarrollo', 'meta' => 'Metas de aprendizaje'][$section] ?? '';
    $fixedTitle = $slotKey !== null;
@endphp
<div>
<x-portal.modal :title="$item ? 'Reemplazar PDF' : 'Subir documento'" icon="cloud-upload" close="$wire.$parent.closeForm()" max-width="max-w-[640px]">
    <form wire:submit="save" class="flex flex-col gap-[18px]" novalidate
        x-data="{ uploading: false, failed: false, progress: 0 }"
        x-on:livewire-upload-start="uploading = true; failed = false; progress = 0"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-error="uploading = false; failed = true"
        x-on:livewire-upload-progress="progress = $event.detail.progress">

        @if ($item)
            <div>
                <p class="{{ $label }}">Documento actual</p>
                <p class="text-base font-medium break-words">{{ $item->title }} · {{ $item->original_filename }}</p>
            </div>
        @endif

        <div class="flex flex-col gap-1">
            <x-portal.dropzone id="oficial-archivo" accept=".pdf" :current="$upload?->getClientOriginalName()" zone="flex min-h-[150px] flex-col items-center justify-center gap-2 px-4 py-5 text-center">
                <x-portal.icon name="cloud-upload" class="size-9 text-innov-purple" />
                <span class="text-xl font-extrabold">Arrastra aquí el PDF</span>
                <span class="rounded-[40px] bg-innov-title px-5 py-1.5 text-sm font-extrabold text-white">Seleccionar archivo</span>
            </x-portal.dropzone>
            <p x-show="uploading" x-cloak class="text-sm font-medium" role="status">Subiendo… <span x-text="progress + ' %'"></span></p>
            <p x-show="failed" x-cloak class="{{ $error }}" role="alert">No se pudo subir el archivo. Revisa su tamaño e inténtalo de nuevo.</p>
            @error('upload') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>

        @if ($item)
            <p class="rounded-[10px] border border-innov-orange bg-innov-orange-soft px-4 py-3 text-base font-medium">El PDF nuevo reemplazará al actual para toda la institución.</p>
        @else
            <div class="flex flex-col gap-1">
                <label for="oficial-titulo" class="{{ $label }}">Título *</label>
                <input id="oficial-titulo" type="text" wire:model="title" maxlength="150" list="oficial-sugerencias" @readonly($fixedTitle && $title !== '') class="{{ $field }} read-only:bg-innov-bg">
                <datalist id="oficial-sugerencias">
                    @foreach ($suggestions as $name)
                        <option value="{{ $name }}"></option>
                    @endforeach
                </datalist>
                @error('title') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
            <p class="text-base font-medium"><span class="font-extrabold">Sección:</span> {{ $sectionName }}</p>
            <div class="flex flex-col gap-1">
                <label for="oficial-descripcion" class="{{ $label }}">Descripción</label>
                <textarea id="oficial-descripcion" wire:model="description" maxlength="1000" class="{{ $field }} h-[80px]"></textarea>
                @error('description') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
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

        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="$wire.$parent.closeForm()" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button type="submit" size="md" x-bind:disabled="uploading" wire:loading.attr="disabled" wire:target="save" class="max-sm:min-h-11">
                {{ $item ? 'Reemplazar PDF' : 'Subir documento' }}
            </x-portal.button>
        </div>
    </form>
</x-portal.modal>
</div>
