@php
    $label = 'text-sm font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium disabled:bg-innov-line/40';
    $error = 'text-sm font-medium text-innov-red';
    $card = 'flex min-w-0 flex-col gap-4 rounded-[10px] border border-innov-ink bg-white p-5';
    $dashed = 'inline-flex min-h-11 min-w-0 cursor-pointer items-center justify-center gap-2 rounded-[10px] border border-dashed border-innov-title px-4 py-2 text-center text-sm font-extrabold text-innov-purple has-focus-visible:outline-2 has-focus-visible:outline-innov-purple';
    $title_ = $uuid ? 'Editar proyecto' : 'Crear proyecto';
    $locked = $startedIds !== [];
    $materials = $project?->materials->whereNotIn('id', $removedMaterials) ?? collect();
@endphp
<div x-data="{ dirty: false, leaving: false }"
    x-on:form-errors.window="$nextTick(() => setTimeout(() => $el.querySelector('[role=alert]')?.closest('[data-campo]')?.querySelector('input, textarea, select')?.focus(), 100))">
    <form wire:submit="save" class="flex flex-col gap-5" novalidate x-on:input="dirty = true" x-on:change="dirty = true">
        <x-portal.breadcrumb :items="['Proyectos' => route('portal.projects')]" :current="$title_" />

        <section class="{{ $card }}">
            <h2 class="text-lg font-extrabold text-innov-purple">Datos del proyecto</h2>

            <fieldset data-campo class="flex flex-col gap-1.5">
                <legend class="{{ $label }} mb-1.5">Tipo de proyecto *</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Modules\Project\Support\ProjectTypes::ALL as $key => $info)
                        @if (! $uuid || \App\Modules\Project\Support\ProjectStructure::allows($key, $structure))
                            <x-portal.option-chip type="radio" name="tipo" value="{{ $key }}" wire:model.live="type">{{ $info['name'] }}</x-portal.option-chip>
                        @endif
                    @endforeach
                </div>
                @error('type') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <div class="grid gap-3 sm:grid-cols-2">
                <div data-campo class="flex flex-col gap-1">
                    <label for="p-nombre" class="{{ $label }}">Nombre del proyecto *</label>
                    <input id="p-nombre" type="text" wire:model="title" maxlength="150" placeholder="Escribe el nombre" class="{{ $field }}">
                    @error('title') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <div data-campo class="flex flex-col gap-1">
                    <label for="p-campo" class="{{ $label }}">Campo de pensamiento *</label>
                    <select id="p-campo" wire:model="fieldId" class="{{ $field }}">
                        <option value="">Selecciona el campo</option>
                        @foreach ($fields as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('fieldId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>

            <div data-campo class="flex flex-col gap-1">
                <label for="p-pregunta" class="{{ $label }}">Pregunta o descripción *</label>
                <textarea id="p-pregunta" wire:model="question" rows="3" maxlength="1000" placeholder="Escribe la pregunta que guía el proyecto" class="{{ $field }}"></textarea>
                @error('question') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div data-campo class="flex flex-col gap-1">
                    <label for="p-ciclo" class="{{ $label }}">Ciclo *</label>
                    <select id="p-ciclo" wire:model.live="cycleId" @disabled($locked) class="{{ $field }}">
                        <option value="">Selecciona el ciclo</option>
                        @foreach ($cycles as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('cycleId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <div data-campo class="flex flex-col gap-1">
                    <label for="p-grado" class="{{ $label }}">Grado *</label>
                    <select id="p-grado" wire:model="gradeId" @disabled($locked) class="{{ $field }}">
                        <option value="">{{ $cycleId === '' ? 'Primero elige el ciclo' : 'Selecciona el grado' }}</option>
                        @foreach ($grades as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('gradeId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
            @if ($locked)
                <p class="text-sm font-medium text-innov-muted">Ya hay entregas: el ciclo y el grado no se pueden cambiar.</p>
            @endif

            <div class="grid gap-3 sm:grid-cols-2">
                <div data-campo class="flex flex-col gap-1">
                    <label for="p-inicio" class="{{ $label }}">Fecha de inicio *</label>
                    <input id="p-inicio" type="date" wire:model="startsOn" class="{{ $field }}">
                    @error('startsOn') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <div data-campo class="flex flex-col gap-1">
                    <label for="p-cierre" class="{{ $label }}">Fecha de cierre *</label>
                    <input id="p-cierre" type="date" wire:model="closesOn" class="{{ $field }}" aria-describedby="p-cierre-ayuda">
                    <p id="p-cierre-ayuda" class="text-sm text-innov-muted">Después de esta fecha los estudiantes no podrán entregar.</p>
                    @error('closesOn') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg font-extrabold text-innov-purple">Material para los estudiantes</h2>

            <div data-campo class="flex flex-col gap-1">
                <label for="p-guia" class="{{ $label }}">Guía de la institución</label>
                <select id="p-guia" wire:model="guideId" class="{{ $field }}" aria-describedby="p-guia-ayuda">
                    <option value="">{{ $guides->isEmpty() ? 'No hay PDF para este tipo y ciclo' : 'Sin guía' }}</option>
                    @foreach ($guides as $item)
                        <option value="{{ $item->id }}">{{ $item->title }}</option>
                    @endforeach
                </select>
                <p id="p-guia-ayuda" class="text-sm text-innov-muted">Los estudiantes de este proyecto podrán abrirla.</p>
                @error('guideId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label data-campo class="{{ $dashed }}">
                    <x-portal.icon name="upload" class="size-4" /> Imagen del proyecto
                    <input type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <label class="{{ $dashed }}">
                    <x-portal.icon name="upload" class="size-4" /> Subir foto o archivo
                    <input type="file" wire:model="uploads" multiple accept="image/jpeg,image/png,image/webp,.pdf,.docx,.xlsx,.pptx" class="sr-only">
                </label>
            </div>
            <p wire:loading wire:target="cover, uploads" class="text-sm text-innov-muted">Subiendo…</p>
            @error('cover') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror

            @if ($cover)
                <p class="flex flex-wrap items-center gap-2 text-sm font-medium">Imagen nueva: {{ $cover->getClientOriginalName() }}
                    <button type="button" wire:click="$set('cover', null)" class="min-h-11 font-extrabold text-innov-red">Quitar</button></p>
            @elseif ($project?->cover_path && ! $removeCover)
                <p class="flex flex-wrap items-center gap-2 text-sm font-medium">El proyecto ya tiene imagen.
                    <button type="button" wire:click="$set('removeCover', true)" class="min-h-11 font-extrabold text-innov-red">Quitar</button></p>
            @endif

            <div data-campo class="flex flex-wrap items-start gap-2">
                <label for="p-link" class="sr-only">Pegar un link</label>
                <input id="p-link" type="url" wire:model="linkInput" placeholder="Pegar un link (https://…)" x-on:keydown.enter.prevent="$wire.addLink()" class="{{ $field }} flex-1 basis-56">
                <x-portal.button variant="secondary" size="md" wire:click="addLink" class="gap-2 max-sm:min-h-11"><x-portal.icon name="link" class="size-4" /> Agregar link</x-portal.button>
                @error('linkInput') <p class="{{ $error }} w-full" role="alert">{{ $message }}</p> @enderror
            </div>

            @if ($materials->isNotEmpty() || $newFiles !== [] || $links !== [])
                <ul class="divide-y divide-innov-line">
                    @foreach ($materials as $material)
                        <li wire:key="m-{{ $material->id }}" class="flex items-center gap-2 py-1">
                            <span class="min-w-0 flex-1 text-sm font-medium break-all">{{ $material->title }}</span>
                            <button type="button" wire:click="removeMaterial({{ $material->id }})" class="min-h-11 text-sm font-extrabold text-innov-red" aria-label="Quitar {{ $material->title }}">Quitar</button>
                        </li>
                    @endforeach
                    @foreach ($newFiles as $i => $file)
                        <li wire:key="f-{{ $i }}" class="flex flex-wrap items-center gap-2 py-1">
                            <span class="min-w-0 flex-1 text-sm font-medium break-all">{{ $file->getClientOriginalName() }}</span>
                            <button type="button" wire:click="removeNewFile({{ $i }})" class="min-h-11 text-sm font-extrabold text-innov-red" aria-label="Quitar {{ $file->getClientOriginalName() }}">Quitar</button>
                            @error("newFiles.{$i}") <p class="{{ $error }} w-full" role="alert">{{ $message }}</p> @enderror
                        </li>
                    @endforeach
                    @foreach ($links as $i => $url)
                        <li wire:key="l-{{ $i }}" class="flex items-center gap-2 py-1">
                            <span class="min-w-0 flex-1 text-sm font-medium break-all">{{ $url }}</span>
                            <button type="button" wire:click="removeLink({{ $i }})" class="min-h-11 text-sm font-extrabold text-innov-red" aria-label="Quitar el link {{ $url }}">Quitar</button>
                        </li>
                    @endforeach
                </ul>
            @endif
            @error('newFiles') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </section>

        <section class="{{ $card }}">
            <div>
                <h2 class="text-lg font-extrabold text-innov-purple">Actividades y fechas de entrega</h2>
                <p class="font-medium">Cada fecha aparece en el calendario del estudiante.</p>
            </div>

            @php $options = \App\Modules\Project\Support\ProjectStructure::options($type); @endphp
            @if (! $uuid && count($options) > 1)
                <fieldset class="flex flex-col gap-1.5">
                    <legend class="{{ $label }} mb-1.5">¿Cómo se organiza?</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($options as $option)
                            <x-portal.option-chip type="radio" name="organizacion" value="{{ $option }}" wire:model.live="structure">{{ \App\Modules\Project\Support\ProjectStructure::LABELS[$option] }}</x-portal.option-chip>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            @foreach ($activities as $i => $activity)
                <fieldset wire:key="{{ $activity['key'] }}" class="flex min-w-0 flex-col gap-3 rounded-[10px] bg-innov-purple-soft/50 p-4">
                    <legend class="sr-only">Actividad {{ $i + 1 }}</legend>
                    <div class="flex flex-wrap items-start gap-3">
                        <div data-campo class="flex min-w-0 flex-1 basis-56 flex-col gap-1">
                            <label for="a-{{ $activity['key'] }}" class="{{ $label }}">Actividad {{ $i + 1 }} *</label>
                            <textarea id="a-{{ $activity['key'] }}" wire:model="activities.{{ $i }}.text" rows="2" maxlength="500" placeholder="Escribe qué debe hacer el estudiante" class="{{ $field }}"></textarea>
                            @error("activities.{$i}.text") <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div data-campo class="flex flex-col gap-1">
                            <label for="d-{{ $activity['key'] }}" class="{{ $label }}">Fecha de entrega *</label>
                            <input id="d-{{ $activity['key'] }}" type="date" wire:model="activities.{{ $i }}.due_date" class="{{ $field }}">
                            @error("activities.{$i}.due_date") <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                        </div>
                        @if (count($activities) > 1 && ! in_array($activity['id'], $startedIds, true))
                            <button type="button" wire:click="removeActivity('{{ $activity['key'] }}')" x-on:click="dirty = true" class="mt-5 flex size-11 cursor-pointer items-center justify-center rounded-full border border-innov-red text-innov-red" aria-label="Quitar la actividad {{ $i + 1 }}"><x-portal.icon name="trash" class="size-4" /></button>
                        @endif
                    </div>
                    @if (in_array($activity['id'], $startedIds, true))
                        <p class="text-sm font-medium text-innov-muted">Ya tiene entregas: no se puede quitar.</p>
                    @endif

                    @if ($structure === 'fases')
                        <div data-campo class="flex flex-col gap-1">
                            <label for="f-{{ $activity['key'] }}" class="{{ $label }}">Fase *</label>
                            <select id="f-{{ $activity['key'] }}" wire:model="activities.{{ $i }}.phase" class="{{ $field }}">
                                <option value="">Selecciona la fase</option>
                                @foreach (\App\Modules\Project\Models\Phase::INSTITUTIONAL_NAMES as $order => $name)
                                    <option value="{{ $order }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            @error("activities.{$i}.phase") <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div data-campo class="flex flex-col gap-1.5">
                        <span class="{{ $label }}" id="q-{{ $activity['key'] }}">¿Qué debe entregar?</span>
                        <div class="flex flex-wrap gap-2" role="group" aria-labelledby="q-{{ $activity['key'] }}">
                            @foreach (\App\Modules\Project\Models\ExpectedEvidence::FORMATS as $key => $text)
                                <x-portal.option-chip value="{{ $key }}" wire:model="activities.{{ $i }}.formats">{{ $text }}</x-portal.option-chip>
                            @endforeach
                        </div>
                        @error("activities.{$i}.formats") <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    </div>
                </fieldset>
            @endforeach
            @error('activities') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror

            @if (count($activities) < \App\Modules\Project\Actions\CreateProjectWithActivitiesAction::MAX_ACTIVITIES)
                <x-portal.button variant="secondary" size="md" wire:click="addActivity" x-on:click="dirty = true" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Agregar actividad</x-portal.button>
            @endif
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg font-extrabold text-innov-purple">Cómo se califica</h2>
            <div data-campo class="flex flex-col gap-1">
                <label for="p-rubrica" class="{{ $label }}">Rúbrica *</label>
                <select id="p-rubrica" wire:model="rubricId" @disabled($hasEvaluations) class="{{ $field }}">
                    <option value="">Selecciona una rúbrica creada</option>
                    @foreach ($rubrics as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
                @error('rubricId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                @if ($hasEvaluations)
                    <p class="text-sm font-medium text-innov-muted">Ya hay evaluaciones: la rúbrica no se puede cambiar.</p>
                @endif
                @can('create', \App\Modules\Assessment\Models\Rubric::class)
                    <a href="{{ route('portal.rubrics.create') }}" target="_blank" rel="noopener" class="inline-flex min-h-11 w-fit items-center text-sm font-extrabold text-innov-purple hover:underline">Crear rúbrica (se abre en otra pestaña)</a>
                @endcan
            </div>
            <p class="rounded-[10px] border border-innov-purple bg-innov-purple-soft px-4 py-3 font-medium">Calificas en Sistema de evaluación. El estudiante y su familia ven el nivel que asignes.</p>
        </section>

        @if ($project && \App\Filament\Academic\Resources\Projects\ProjectResource::canAccess())
            <a href="{{ route('filament.academic.resources.projects.edit', $project) }}" class="inline-flex min-h-11 w-fit items-center text-sm font-extrabold text-innov-muted hover:underline">Gestión avanzada</a>
        @endif

        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="dirty ? leaving = true : Livewire.navigate('{{ route('portal.projects') }}')" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button type="submit" size="md" wire:loading.attr="disabled" wire:target="save, cover, uploads" class="max-sm:min-h-11">{{ $uuid ? 'Guardar cambios' : 'Crear proyecto' }}</x-portal.button>
        </div>
    </form>

    <template x-if="leaving">
        <x-portal.modal title="¿Salir sin guardar?" close="leaving = false">
            <p class="font-medium">Lo que escribiste se perderá.</p>
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" x-on:click="leaving = false" class="max-sm:min-h-11">Seguir editando</x-portal.button>
                <x-portal.button variant="danger" size="md" x-on:click="Livewire.navigate('{{ route('portal.projects') }}')" class="max-sm:min-h-11">Salir sin guardar</x-portal.button>
            </div>
        </x-portal.modal>
    </template>

    @if ($createdProject)
        <x-portal.modal title="Tu proyecto fue creado" icon="check" icon-class="text-innov-green" close="Livewire.navigate('{{ route('portal.projects') }}')">
            <div class="rounded-[10px] border border-innov-ink p-3">
                <p class="font-extrabold break-words">{{ $createdProject->title }}</p>
                <p class="text-sm font-medium">Grado {{ $createdProject->schoolGrade?->level }} · Cierra: {{ $createdProject->closes_on->locale('es')->translatedFormat('j \d\e F') }}</p>
            </div>
            <p class="rounded-[10px] border border-innov-green bg-innov-green-soft px-4 py-3 text-sm font-medium">Los estudiantes ya lo ven en Mis proyectos y las fechas quedaron en su calendario.</p>
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" :href="route('portal.projects.create', ['tipo' => $createdProject->type])" class="max-sm:min-h-11">Crear otro</x-portal.button>
                <x-portal.button size="md" :href="route('portal.projects')" class="max-sm:min-h-11">Ver proyectos</x-portal.button>
            </div>
        </x-portal.modal>
    @endif
</div>
