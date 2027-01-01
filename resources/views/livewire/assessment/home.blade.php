<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Sistema de evaluación</h1>

    <div class="grid gap-5 sm:grid-cols-2">
        <x-portal.listbox name="cycle" label="Ciclo" :value="$cycle" :options="$cycleOptions" />
        <x-portal.listbox name="field" label="Campo de pensamiento" :value="$field" :options="$fieldOptions" />
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <section class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-innov-orange-soft p-5">
            <h2 class="flex items-center gap-2 text-2xl font-extrabold"><x-portal.icon name="file" class="size-6 text-innov-orange" /> Rúbricas</h2>
            <p class="font-medium">Mira los criterios y niveles de tus proyectos.</p>
            <div class="mt-auto flex flex-wrap gap-3">
                <x-portal.button size="md" :href="route('portal.rubrics')" class="max-sm:min-h-11">Ver rúbricas</x-portal.button>
                @can('create', \App\Modules\Assessment\Models\Rubric::class)
                    <x-portal.button variant="secondary" size="md" :href="route('portal.rubrics.create')" class="bg-white max-sm:min-h-11">Crear rúbrica</x-portal.button>
                @endcan
            </div>
        </section>
        @can('submissions.evaluate')
            <section class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-innov-green-soft p-5">
                <h2 class="flex items-center gap-2 text-2xl font-extrabold"><x-portal.icon name="check" class="size-6 text-innov-green-ink" /> Evaluar</h2>
                <p class="font-medium">Registra los logros de cada estudiante por criterio.</p>
                <div class="mt-auto">
                    <x-portal.button size="md" :href="route('portal.evaluate')" class="max-sm:min-h-11">Evaluar estudiantes</x-portal.button>
                </div>
            </section>
        @endcan
    </div>

    <x-portal.button size="md" :href="route('portal.rubrics')" class="max-sm:min-h-11">Ver todas las rúbricas</x-portal.button>

    @if ($rubrics->isEmpty())
        <x-portal.empty-state>No hay rúbricas con estos filtros.</x-portal.empty-state>
    @else
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($rubrics as $rubric)
                @include('livewire.assessment.partials.rubric-card')
            @endforeach
        </div>
    @endif

    @include('livewire.assessment.partials.delete-rubric')
</div>
