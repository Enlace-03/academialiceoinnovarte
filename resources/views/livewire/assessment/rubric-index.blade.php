<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-portal.breadcrumb :items="['Sistema de evaluación' => route('portal.assessment')]" current="Rúbricas" />
        @can('create', \App\Modules\Assessment\Models\Rubric::class)
            <x-portal.button size="md" :href="route('portal.rubrics.create')" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Crear rúbrica</x-portal.button>
        @endcan
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-portal.listbox name="cycle" label="Ciclo" :value="$cycle" :options="$cycleOptions" />
        <x-portal.listbox name="field" label="Campo" :value="$field" :options="$fieldOptions" />
        <x-portal.listbox name="grade" label="Grado" :value="$grade" :options="$gradeOptions" />
        <x-portal.listbox name="period" label="Periodo" :value="$period" :options="$periodOptions" />
    </div>

    @if (session('rubric-notice'))
        <p role="status" class="rounded-[10px] border border-innov-green bg-innov-green-pale px-4 py-3 font-medium">{{ session('rubric-notice') }}</p>
    @endif

    @if ($rubrics->isEmpty())
        <x-portal.empty-state>No hay rúbricas con estos filtros.</x-portal.empty-state>
    @else
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($rubrics as $rubric)
                @include('livewire.assessment.partials.rubric-card')
            @endforeach
        </div>
    @endif

    @if ($total > $rubrics->count())
        <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
    @endif

    @include('livewire.assessment.partials.delete-rubric')
</div>
