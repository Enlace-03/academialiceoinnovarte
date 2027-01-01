<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="['Sistema de evaluación' => route('portal.assessment'), 'Rúbricas' => route('portal.rubrics')]" :current="$rubric->name" />

    <header class="flex min-w-0 flex-col gap-4 rounded-[10px] border border-innov-ink bg-white p-4 sm:flex-row sm:items-center">
        <x-portal.type-tile :type="$rubric->type" />
        <div class="min-w-0 flex-1">
            <x-portal.project-type-chip :type="$rubric->type" />
            <h1 class="text-xl font-extrabold break-words">{{ $rubric->name }}</h1>
            <p class="text-sm font-medium">{{ $rubric->metaLine() }}</p>
            @if ($rubric->createdBy)
                <p class="text-sm font-extrabold">Creada por: {{ $rubric->createdBy->name }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $rubric)
                <x-portal.button variant="secondary" size="md" :href="route('portal.rubrics.edit', $rubric)" class="gap-2 max-sm:min-h-11"><x-portal.icon name="pencil" class="size-3.5" /> Editar</x-portal.button>
            @endcan
            @can('delete', $rubric)
                <x-portal.button variant="danger-outline" size="md" wire:click="askDelete('{{ $rubric->uuid }}')" class="gap-2 max-sm:min-h-11"><x-portal.icon name="trash" class="size-3.5" /> Eliminar</x-portal.button>
            @endcan
        </div>
    </header>

    @if (\App\Filament\Academic\Resources\Rubrics\RubricResource::canAccess() && auth()->user()->can('update', $rubric))
        <a href="{{ route('filament.academic.resources.rubrics.edit', $rubric) }}" class="inline-flex min-h-11 w-fit items-center text-sm font-extrabold text-innov-muted hover:underline">Gestión avanzada</a>
    @endif

    @can('submissions.evaluate')
        @if ($activities->isEmpty())
            <section class="flex flex-col items-start gap-3 rounded-[10px] border border-innov-ink bg-white p-5">
                <x-portal.empty-state>Ningún proyecto usa esta rúbrica.</x-portal.empty-state>
                @can('create', \App\Modules\Project\Models\Project::class)
                    <x-portal.button size="md" :href="route('portal.projects.create')" class="max-sm:min-h-11">Crear proyecto</x-portal.button>
                @endcan
            </section>
        @else
            @include('livewire.assessment.partials.students')
        @endif
    @endcan

    <x-portal.rubric-table :criteria="$rubric->criteria" />

    @if ($rubric->description)
        <section class="rounded-[10px] border border-innov-ink bg-white p-5">
            <h2 class="text-lg font-extrabold text-innov-purple">Observaciones</h2>
            <p class="font-medium break-words whitespace-pre-line">{{ $rubric->description }}</p>
        </section>
    @endif

    @include('livewire.assessment.partials.delete-rubric')
</div>
