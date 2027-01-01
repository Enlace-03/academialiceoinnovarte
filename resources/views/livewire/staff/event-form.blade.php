@php
    $label = 'text-base font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium';
    $pill = 'group inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-[40px] border border-innov-muted px-3.5 py-1.5 text-base font-medium has-checked:border-innov-purple has-checked:bg-innov-lilac has-checked:text-innov-purple has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-innov-purple sm:min-h-0';
    $error = 'text-sm font-medium text-innov-red';
@endphp

<div>
<x-portal.modal :title="$eventUuid ? 'Editar evento' : 'Crear evento'" icon="calendar" close="$wire.$parent.closeForm()" max-width="max-w-[720px]">
    <form wire:submit="save" class="flex flex-col gap-[18px]" novalidate
        x-data="{ uploading: false, failed: false, progress: 0 }"
        x-on:livewire-upload-start="uploading = true; failed = false; progress = 0"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-error="uploading = false; failed = true"
        x-on:livewire-upload-progress="progress = $event.detail.progress">

        <div class="flex flex-col gap-1">
            <label for="evento-nombre" class="{{ $label }}">Nombre del evento *</label>
            <input id="evento-nombre" type="text" wire:model="title" maxlength="150" placeholder="Escribe el nombre del evento" class="{{ $field }}">
            @error('title') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>

        <fieldset class="flex flex-col gap-1.5">
            <legend class="{{ $label }} mb-1.5">Tipo de evento *</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($types as $key => $info)
                    <label class="{{ $pill }}">
                        <input type="radio" name="tipo" value="{{ $key }}" wire:model="type" class="sr-only">
                        <span class="size-3.5 rounded-full {{ $info['dot'] }}" aria-hidden="true"></span> {{ $info['label'] }}
                    </label>
                @endforeach
            </div>
            @error('type') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </fieldset>

        <div class="flex flex-col gap-2">
            <div @class(['grid gap-3', 'sm:grid-cols-3' => ! $multiDay, 'sm:grid-cols-2' => $multiDay])>
                <div class="flex flex-col gap-1">
                    <label for="evento-fecha" class="{{ $label }}">{{ $multiDay ? 'Fecha de inicio *' : 'Fecha *' }}</label>
                    <input id="evento-fecha" type="date" wire:model="startDate" @if ($minDate) min="{{ $minDate }}" @endif class="{{ $field }}">
                    @error('startDate') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                @if ($multiDay)
                    <div class="flex flex-col gap-1">
                        <label for="evento-fecha-fin" class="{{ $label }}">Fecha de fin *</label>
                        <input id="evento-fecha-fin" type="date" wire:model="endDate" class="{{ $field }}">
                        @error('endDate') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="flex flex-col gap-1">
                    <label for="evento-inicio" class="{{ $label }}">Hora de inicio</label>
                    <input id="evento-inicio" type="time" wire:model="startTime" class="{{ $field }}">
                    @error('startTime') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-1">
                    <label for="evento-fin" class="{{ $label }}">Hora de fin</label>
                    <input id="evento-fin" type="time" wire:model="endTime" class="{{ $field }}">
                    @error('endTime') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
            <label class="flex min-h-11 w-fit cursor-pointer items-center gap-2 text-base font-medium sm:min-h-0">
                <input type="checkbox" wire:model.live="multiDay" class="size-4 accent-innov-purple"> Dura varios días
            </label>
            @if ($multiDay)
                <p class="text-sm font-medium text-innov-muted">El horario se repite cada día.</p>
            @endif
        </div>

        <div class="flex flex-col gap-1">
            <label for="evento-lugar" class="{{ $label }}">Lugar o enlace</label>
            <input id="evento-lugar" type="text" wire:model="place" maxlength="191" placeholder="Escribe el lugar o pega el enlace" class="{{ $field }}">
            @error('place') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>

        <fieldset class="flex flex-col gap-1.5">
            <legend class="{{ $label }} mb-1.5">¿Quiénes participan? *</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['forTeachers' => 'Docentes', 'forFamilies' => 'Familias', 'forStudents' => 'Estudiantes'] as $property => $name)
                    <label class="{{ $pill }}">
                        <input type="checkbox" wire:model.live="{{ $property }}" class="sr-only">
                        <x-portal.icon name="check" class="hidden size-3.5 group-has-checked:inline-block" /> {{ $name }}
                    </label>
                @endforeach
            </div>
            @error('participants') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </fieldset>

        @if ($forFamilies || $forStudents)
            <fieldset class="flex flex-col gap-2">
                <legend class="{{ $label }} mb-1.5">¿De qué grados?</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (['all' => 'Todo el colegio', 'some' => 'Elegir ciclos o grados'] as $value => $name)
                        <label class="{{ $pill }}">
                            <input type="radio" name="alcance" value="{{ $value }}" wire:model.live="gradeScope" class="sr-only"> {{ $name }}
                        </label>
                    @endforeach
                </div>
                @if ($gradeScope === 'some')
                    @foreach ($cycles as $cycle)
                        @php $cycleIds = $cycle->schoolGrades->pluck('id')->map(fn ($id) => (string) $id)->all(); @endphp
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ $cycle->name }}" wire:key="ciclo-{{ $cycle->id }}">
                            <button type="button" wire:click="toggleCycle({{ $cycle->id }})" aria-pressed="{{ array_diff($cycleIds, $gradeIds) === [] ? 'true' : 'false' }}"
                                class="min-h-11 w-full cursor-pointer rounded-[40px] border border-innov-muted px-3.5 py-1.5 text-left text-base font-extrabold aria-pressed:border-innov-purple aria-pressed:bg-innov-lilac aria-pressed:text-innov-purple sm:min-h-0 sm:w-36 sm:text-center">{{ $cycle->name }}</button>
                            @foreach ($cycle->schoolGrades as $grade)
                                <label class="{{ $pill }}" wire:key="grado-{{ $grade->id }}">
                                    <input type="checkbox" value="{{ $grade->id }}" wire:model.live="gradeIds" class="sr-only"> {{ $grade->name }}
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                @endif
                @if ($forTeachers && $gradeScope === 'some')
                    <p class="text-sm font-medium text-innov-muted">Los grados limitan a familias y estudiantes; los docentes reciben todos.</p>
                @endif
                @error('gradeIds') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                @error('gradeIds.*') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </fieldset>
        @endif

        <div class="flex flex-col gap-1">
            <label for="evento-descripcion" class="{{ $label }}">Descripción</label>
            <textarea id="evento-descripcion" wire:model="description" maxlength="2000" placeholder="Cuenta de qué se trata el evento" class="{{ $field }} h-[90px]"></textarea>
            @error('description') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col gap-1">
            <p class="{{ $label }}">Foto, video, archivo o link</p>
            <div class="grid gap-3 sm:grid-cols-2">
                {{-- El input no puede salir del DOM: sin él, el aviso de "subida terminada" no llega al formulario. --}}
                <div class="grid min-w-0">
                    <input id="evento-archivo" type="file" wire:model="upload" accept="image/*,.pdf,.docx,.xlsx,.pptx" class="peer sr-only">
                    @if ($currentFile)
                        <div class="flex min-w-0 items-center gap-3 rounded-[10px] border border-innov-purple bg-innov-purple-soft px-3.5 py-3">
                            <x-portal.icon name="doc" class="size-6 text-innov-purple" />
                            <span class="min-w-0 flex-1 truncate text-base font-medium">{{ $currentFile }}</span>
                            <button type="button" wire:click="discardFile" x-on:click="document.getElementById('evento-archivo').value = ''"
                                aria-label="Quitar archivo" class="text-2xl leading-none text-innov-muted hover:text-innov-ink">&times;</button>
                        </div>
                    @else
                        <label for="evento-archivo" class="flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-[10px] border border-dashed border-innov-purple bg-innov-drop px-3.5 py-3 text-base font-extrabold text-innov-purple peer-focus-visible:outline-2 peer-focus-visible:outline-innov-purple">
                            <x-portal.icon name="image" class="size-6" /> Subir foto o archivo
                        </label>
                    @endif
                </div>
                <div class="flex min-w-0 items-center gap-2 rounded-[10px] border border-innov-muted px-3.5">
                    <x-portal.icon name="link" class="size-[18px] text-innov-purple" />
                    <input type="url" wire:model="link" placeholder="O pega un link" aria-label="Link" class="min-h-14 min-w-0 flex-1 text-base font-medium">
                </div>
            </div>
            <p class="text-sm font-medium text-innov-muted">Si es un video, usa un enlace de YouTube.</p>
            <p x-show="uploading" x-cloak class="text-sm font-medium" role="status">Subiendo… <span x-text="progress + ' %'"></span></p>
            <p x-show="failed" x-cloak class="{{ $error }}" role="alert">No se pudo subir el archivo. Revisa su tamaño e inténtalo de nuevo.</p>
            @error('upload') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            @error('link') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="$wire.$parent.closeForm()" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button type="submit" size="md" x-bind:disabled="uploading" wire:loading.attr="disabled" wire:target="save" class="max-sm:min-h-11">
                {{ $eventUuid ? 'Guardar cambios' : 'Crear evento' }}
            </x-portal.button>
        </div>
    </form>
</x-portal.modal>
</div>
