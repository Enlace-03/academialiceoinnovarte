<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="['Sistema de evaluación' => route('portal.assessment')]" current="Evaluar" />

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-portal.listbox name="field" label="Campo" :value="$field" :options="$fieldOptions" />
        <x-portal.listbox name="cycle" label="Ciclo" :value="$cycle" :options="$cycleOptions" />
        <x-portal.listbox name="grade" label="Grado" :value="$grade" :options="$gradeOptions" />
        <x-portal.listbox name="period" label="Periodo" :value="$period" :options="$periodOptions" />
    </div>

    @if ($rubrics->isEmpty())
        <x-portal.empty-state>No hay rúbricas en uso con estos filtros.</x-portal.empty-state>
    @else
        <label class="flex flex-col gap-1 text-sm font-extrabold">
            Rúbrica
            <select wire:model.live="rubric" class="w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3 py-2 text-base font-medium">
                @foreach ($rubrics as $item)
                    <option value="{{ $item->uuid }}" @selected($selected?->is($item))>{{ $item->name }}</option>
                @endforeach
            </select>
        </label>

        @include('livewire.assessment.partials.students')
    @endif
</div>
