@php
    $editing = $thread !== null;
    $noun = $table ? 'mesa interactiva' : 'foro';
    $label = 'text-base font-extrabold';
    $field = 'min-h-11 w-full rounded-[10px] border border-innov-muted bg-white px-3 py-2 text-base font-medium focus:outline-2 focus:outline-innov-purple';
    $error = 'text-sm font-medium text-innov-red';
    $isProject = ! $table && $category === 'proyecto';
@endphp
<div>
    <x-portal.modal :title="($editing ? 'Editar ' : 'Crear ').$noun" :icon="$table ? 'groups' : 'forum'" close="$wire.$parent.closeForm()" max-width="max-w-[640px]">
        <form wire:submit="save" class="flex flex-col gap-4" novalidate>
            <div class="flex flex-col gap-1">
                <label for="hilo-tipo" class="{{ $label }}">{{ $table ? 'Tipo de mesa' : 'Tipo de foro' }} *</label>
                <select id="hilo-tipo" wire:model.live="category" @disabled($editing && $thread->kind === 'proyecto') class="{{ $field }}">
                    <option value="">Selecciona el tipo</option>
                    @foreach ($categories as $value => $option)
                        <option value="{{ $value }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
                @error('category') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col gap-1">
                <label for="hilo-nombre" class="{{ $label }}">Nombre *</label>
                <input id="hilo-nombre" type="text" wire:model="title" maxlength="150" placeholder="Escribe un título para {{ $table ? 'la mesa' : 'el foro' }}" class="{{ $field }}">
                @error('title') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col gap-1">
                <label for="hilo-descripcion" class="{{ $label }}">Descripción *</label>
                <textarea id="hilo-descripcion" wire:model="description" rows="3" maxlength="2000" placeholder="{{ $table ? 'Explica la actividad, el reto o la pregunta' : 'Explica qué se va a conversar y cómo participar' }}" class="{{ $field }}"></textarea>
                @error('description') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col gap-1">
                <label for="hilo-cierre" class="{{ $label }}">Fecha de cierre *</label>
                <input id="hilo-cierre" type="date" wire:model="closesOn" min="{{ $today }}" @if ($maxDate) max="{{ $maxDate }}" @endif class="{{ $field }}">
                @if ($table)
                    <p class="text-sm font-medium text-innov-purple">Se puede participar durante una semana como máximo (7 días).</p>
                @endif
                @error('closesOn') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                @error('closes_on') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>

            @if ($isProject)
                @if (! $editing)
                    <div class="flex flex-col gap-1">
                        <label for="hilo-proyecto" class="{{ $label }}">Proyecto *</label>
                        <select id="hilo-proyecto" wire:model.live="projectId" class="{{ $field }}">
                            <option value="">Selecciona el proyecto</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->title }}</option>
                            @endforeach
                        </select>
                        @error('projectId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    </div>
                    @if ($phases->isNotEmpty())
                        <div class="flex flex-col gap-1">
                            <label for="hilo-fase" class="{{ $label }}">Fase o actividad (opcional)</label>
                            <select id="hilo-fase" wire:model="phaseId" class="{{ $field }}">
                                <option value="">Todo el proyecto</option>
                                @foreach ($phases as $phase)
                                    <option value="{{ $phase->id }}">{{ $phase->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-sm font-medium text-innov-muted">Si eliges una, participar cuenta en el avance.</p>
                        </div>
                    @endif
                @endif
            @else
                <fieldset class="flex flex-col gap-2">
                    <legend class="{{ $label }} mb-1.5">{{ $table ? '¿Quiénes participan?' : 'Asignar a' }} *</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($table ? ['all' => 'Toda la comunidad', 'cycle' => 'Un ciclo', 'grade' => 'Un grupo'] : ['grade' => 'Un grupo', 'cycle' => 'Un ciclo', 'all' => 'Todos los ciclos'] as $value => $text)
                            <x-portal.option-chip type="radio" name="audiencia" value="{{ $value }}" wire:model.live="audience">{{ $text }}</x-portal.option-chip>
                        @endforeach
                    </div>
                    @if ($audience === 'grade')
                        <label class="sr-only" for="hilo-grado">Grado</label>
                        <select id="hilo-grado" wire:model="gradeId" class="{{ $field }}">
                            <option value="">Selecciona el grupo</option>
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                            @endforeach
                        </select>
                        @error('gradeId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    @elseif ($audience === 'cycle')
                        <label class="sr-only" for="hilo-ciclo">Ciclo</label>
                        <select id="hilo-ciclo" wire:model="cycleId" class="{{ $field }}">
                            <option value="">Selecciona el ciclo</option>
                            @foreach ($cycles as $cycle)
                                <option value="{{ $cycle->id }}">{{ $cycle->name }}</option>
                            @endforeach
                        </select>
                        @error('cycleId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    @elseif ($table)
                        <p class="text-sm font-medium text-innov-muted">Estudiantes y docentes de todos los ciclos.</p>
                    @endif
                </fieldset>
            @endif

            <div class="flex flex-col gap-2">
                <span class="{{ $label }}">Portada, foto, archivo o link</span>
                <label class="text-sm font-medium" for="hilo-portada">Imagen de portada (PNG, JPG o WebP)</label>
                <input id="hilo-portada" type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="text-sm">
                @error('cover') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                <label class="text-sm font-medium" for="hilo-archivos">Subir foto o archivo (PDF, Word, Excel, PowerPoint)</label>
                <input id="hilo-archivos" type="file" wire:model="files" multiple accept="image/jpeg,image/png,image/webp,.pdf,.docx,.xlsx,.pptx" class="text-sm">
                @error('files') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                <label class="sr-only" for="hilo-link">Link</label>
                <input id="hilo-link" type="url" wire:model="link" placeholder="O pega un link" class="{{ $field }}">
                @error('link') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                @error('links') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                <p wire:loading wire:target="cover,files" class="text-sm font-medium text-innov-muted" role="status">Subiendo…</p>
                @foreach ($attachments as $attachment)
                    <label class="flex min-h-11 items-center gap-2 text-sm font-medium sm:min-h-0" wire:key="adj-{{ $attachment->uuid }}">
                        <input type="checkbox" value="{{ $attachment->id }}" wire:model="removeIds" class="size-4 accent-innov-purple">
                        Quitar {{ $attachment->type === 'cover' ? 'la portada' : $attachment->label() }}
                    </label>
                @endforeach
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" x-on:click="$wire.$parent.closeForm()" class="max-sm:min-h-11">Cancelar</x-portal.button>
                <x-portal.button size="md" type="submit" wire:loading.attr="disabled" class="max-sm:min-h-11">{{ $editing ? 'Guardar cambios' : ($table ? 'Crear mesa' : 'Crear foro') }}</x-portal.button>
            </div>
        </form>
    </x-portal.modal>
</div>
