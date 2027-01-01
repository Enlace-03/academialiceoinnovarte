@php
    $label = 'text-base font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium';
    $error = 'text-sm font-medium text-innov-red';
@endphp
<div>
<x-portal.modal title="Subir PDF" icon="cloud-upload" close="$wire.$parent.closeGoal()" max-width="max-w-[640px]">
    <form wire:submit="save" class="flex flex-col gap-[18px]" novalidate
        x-data="{ uploading: false, failed: false, progress: 0 }"
        x-on:livewire-upload-start="uploading = true; failed = false; progress = 0"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-error="uploading = false; failed = true"
        x-on:livewire-upload-progress="progress = $event.detail.progress">
        <div class="flex flex-col gap-1">
            <label for="meta-campo" class="{{ $label }}">Campo de pensamiento *</label>
            <select id="meta-campo" wire:model.live="topic" class="{{ $field }}">
                <option value="">Selecciona el campo</option>
                @foreach ($topics as $key => $info)
                    <option value="{{ $key }}">{{ $info['name'] }}</option>
                @endforeach
            </select>
            @error('topic') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="flex flex-col gap-1">
                <label for="meta-ciclo" class="{{ $label }}">Ciclo *</label>
                <select id="meta-ciclo" wire:model.live="cycle" class="{{ $field }}">
                    <option value="todos">Todos los ciclos</option>
                    @foreach ($cycles as $option)
                        <option value="{{ $option->order }}">{{ $option->name }}</option>
                    @endforeach
                </select>
                @error('cycle') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col gap-1">
                <label for="meta-anio" class="{{ $label }}">Año lectivo *</label>
                <select id="meta-anio" wire:model.live="year" class="{{ $field }}">
                    @foreach ($years as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                @error('year') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="flex flex-col gap-1">
            <label for="meta-descripcion" class="{{ $label }}">Descripción breve</label>
            <textarea id="meta-descripcion" wire:model="description" maxlength="300" class="{{ $field }} h-[80px]"></textarea>
            @error('description') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="flex flex-col gap-1">
            <x-portal.dropzone id="meta-archivo" accept=".pdf" :current="$upload?->getClientOriginalName()" zone="flex min-h-[120px] flex-col items-center justify-center gap-2 px-4 py-4 text-center">
                <x-portal.icon name="cloud-upload" class="size-9 text-innov-purple" />
                <span class="text-base font-extrabold">Arrastra aquí el PDF o búscalo en tu equipo</span>
            </x-portal.dropzone>
            <p x-show="uploading" x-cloak class="text-sm font-medium" role="status">Subiendo… <span x-text="progress + ' %'"></span></p>
            <p x-show="failed" x-cloak class="{{ $error }}" role="alert">No se pudo subir el archivo. Revisa su tamaño e inténtalo de nuevo.</p>
            @error('upload') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>
        @if ($exists)
            <p class="rounded-[10px] border border-innov-orange bg-innov-orange-soft px-4 py-3 text-base font-medium" role="status">Ya hay un PDF para este campo, ciclo y año. Si continúas, lo reemplazas.</p>
        @endif
        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="$wire.$parent.closeGoal()" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button type="submit" size="md" x-bind:disabled="uploading" wire:loading.attr="disabled" wire:target="save" class="max-sm:min-h-11">Subir PDF</x-portal.button>
        </div>
    </form>
</x-portal.modal>
</div>
