@php
    $label = 'text-sm font-extrabold';
    $field = 'w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3.5 py-[9px] text-base font-medium';
    $error = 'text-sm font-medium text-innov-red';
    $looks = \App\Modules\Assessment\Support\LevelLook::ALL;
    $back = $uuid ? route('portal.rubrics.show', $uuid) : route('portal.rubrics');
    $title = $uuid ? 'Editar rúbrica' : 'Crear rúbrica';
@endphp
<div x-data="{ dirty: false, leaving: false }">
    <form wire:submit="save" class="flex flex-col gap-5" novalidate x-on:input="dirty = true" x-on:change="dirty = true">
        <x-portal.breadcrumb :items="['Sistema de evaluación' => route('portal.assessment'), 'Rúbricas' => route('portal.rubrics')]" :current="$title" />

        <section class="flex flex-col gap-4 rounded-[10px] border border-innov-ink bg-white p-5">
            <fieldset class="flex flex-col gap-1.5">
                <legend class="{{ $label }} mb-1.5">Tipo de proyecto *</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Modules\Project\Support\ProjectTypes::ALL as $key => $info)
                        <x-portal.option-chip type="radio" name="tipo" value="{{ $key }}" wire:model="type" :icon="$info['icon']">{{ $info['name'] }}</x-portal.option-chip>
                    @endforeach
                </div>
                @error('type') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <label for="rubrica-nombre" class="{{ $label }}">Nombre del proyecto *</label>
                    <input id="rubrica-nombre" type="text" wire:model="name" maxlength="150" placeholder="Escribe el nombre del proyecto" class="{{ $field }}">
                    @error('name') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-1">
                    <label for="rubrica-campo" class="{{ $label }}">Campo de pensamiento *</label>
                    <select id="rubrica-campo" wire:model="fieldId" class="{{ $field }}">
                        <option value="">Selecciona el campo</option>
                        @foreach ($fields as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('fieldId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="flex flex-col gap-1">
                    <label for="rubrica-ciclo" class="{{ $label }}">Ciclo *</label>
                    <select id="rubrica-ciclo" wire:model.live="cycleId" class="{{ $field }}">
                        <option value="">Selecciona el ciclo</option>
                        @foreach ($cycles as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('cycleId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-1">
                    <label for="rubrica-grado" class="{{ $label }}">Grado *</label>
                    <select id="rubrica-grado" wire:model="gradeId" class="{{ $field }}">
                        <option value="">{{ $cycleId === '' ? 'Primero elige el ciclo' : 'Selecciona el grado' }}</option>
                        @foreach ($grades as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('gradeId') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-1">
                    <label for="rubrica-periodo" class="{{ $label }}">Periodo o semestre *</label>
                    <select id="rubrica-periodo" wire:model="period" class="{{ $field }}">
                        <option value="">Selecciona el periodo</option>
                        @foreach (\App\Modules\Assessment\Models\Rubric::PERIODS as $value => $text)
                            <option value="{{ $value }}">{{ $text }}</option>
                        @endforeach
                    </select>
                    @error('period') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <div>
            <h2 class="text-lg font-extrabold text-innov-purple">Criterios y niveles de logro</h2>
            <p class="font-medium">Agrega los criterios que necesites. Cada uno tiene 4 niveles, siempre redactados en positivo.</p>
            @if ($frozen)
                <p class="mt-2 rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 text-sm font-medium">Esta rúbrica ya tiene evaluaciones: puedes corregir los textos, pero no agregar ni quitar criterios.</p>
            @endif
            @error('criteria') <p class="{{ $error }} mt-2" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col gap-3">
            @foreach ($criteria as $i => $criterion)
                <fieldset wire:key="{{ $criterion['key'] }}" class="grid min-w-0 gap-2 rounded-[10px] border border-innov-ink bg-white p-4 lg:grid-cols-[minmax(0,1.4fr)_repeat(4,minmax(0,1fr))]">
                    <legend class="sr-only">Criterio {{ $i + 1 }}</legend>
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center justify-between gap-2">
                            <label for="criterio-{{ $criterion['key'] }}" class="{{ $label }}">Criterio {{ $i + 1 }}</label>
                            @if (! $frozen && count($criteria) > 1)
                                <button type="button" wire:click="removeCriterion('{{ $criterion['key'] }}')" x-on:click="dirty = true" class="flex size-11 cursor-pointer items-center justify-center rounded-full text-innov-red hover:bg-innov-red-soft" aria-label="Quitar el criterio {{ $i + 1 }}"><x-portal.icon name="trash" class="size-4" /></button>
                            @endif
                        </div>
                        <textarea id="criterio-{{ $criterion['key'] }}" wire:model="criteria.{{ $i }}.name" rows="3" maxlength="150" placeholder="Escribe el criterio {{ $i + 1 }}" class="{{ $field }} text-sm"></textarea>
                        @error("criteria.{$i}.name") <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    </div>
                    @foreach ($looks as $key => $look)
                        <div class="flex flex-col gap-1 rounded-[10px] p-2 {{ $look['soft'] }}">
                            <label for="nivel-{{ $criterion['key'] }}-{{ $key }}" class="flex items-center gap-1.5 text-sm font-extrabold {{ $look['head'] }}"><x-portal.icon :name="$look['icon']" class="size-4 {{ $look['tint'] }}" /> {{ $look['label'] }}</label>
                            <textarea id="nivel-{{ $criterion['key'] }}-{{ $key }}" wire:model="criteria.{{ $i }}.levels.{{ $key }}" rows="3" maxlength="500" placeholder="Describe este logro en positivo" class="w-full min-w-0 flex-1 rounded-lg bg-white/70 px-2 py-1.5 text-sm font-medium"></textarea>
                            @error("criteria.{$i}.levels.{$key}") <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </fieldset>
            @endforeach
        </div>

        @if (! $frozen && count($criteria) < \App\Modules\Assessment\Support\RubricData::MAX_CRITERIA)
            <button type="button" wire:click="addCriterion" x-on:click="dirty = true" class="inline-flex min-h-11 w-fit cursor-pointer items-center gap-2 rounded-[40px] border border-dashed border-innov-title px-5 font-extrabold text-innov-purple"><x-portal.icon name="plus" class="size-3" /> Agregar criterio</button>
        @endif

        <div class="flex flex-col gap-1">
            <label for="rubrica-notas" class="{{ $label }}">Observaciones (opcional)</label>
            <textarea id="rubrica-notas" wire:model="notes" rows="3" maxlength="2000" placeholder="Escribe orientaciones para usar esta rúbrica" class="{{ $field }}"></textarea>
        </div>

        <p class="rounded-[10px] border border-innov-purple bg-innov-purple-soft px-4 py-3 font-medium">La retroalimentación y la valoración general las escribes después, al evaluar a cada estudiante.</p>

        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="dirty ? leaving = true : Livewire.navigate('{{ $back }}')" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button type="submit" size="md" wire:loading.attr="disabled" wire:target="save" class="max-sm:min-h-11">Guardar rúbrica</x-portal.button>
        </div>
    </form>

    <template x-if="leaving">
        <x-portal.modal title="¿Salir sin guardar?" close="leaving = false">
            <p class="font-medium">Lo que escribiste se perderá.</p>
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" x-on:click="leaving = false" class="max-sm:min-h-11">Seguir editando</x-portal.button>
                <x-portal.button variant="danger" size="md" x-on:click="Livewire.navigate('{{ $back }}')" class="max-sm:min-h-11">Salir sin guardar</x-portal.button>
            </div>
        </x-portal.modal>
    </template>
</div>
