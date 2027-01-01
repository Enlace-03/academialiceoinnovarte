{{-- $rubric con cycle, schoolGrade, createdBy y criteria_count; $pending = [rubric_id => n] o null. --}}
<article wire:key="rubrica-{{ $rubric->id }}" class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4">
    <div class="flex items-start gap-3">
        <x-portal.type-tile :type="$rubric->type" />
        <div class="min-w-0">
            <x-portal.project-type-chip :type="$rubric->type" />
            <h2 class="text-lg font-extrabold break-words">{{ $rubric->name }}</h2>
        </div>
    </div>
    @if ($rubric->metaLine() !== '')
        <p class="font-medium">{{ $rubric->metaLine() }}</p>
    @endif
    @if ($rubric->createdBy)
        <p class="font-extrabold break-words">Creada por: {{ $rubric->createdBy->name }}</p>
    @endif
    <p class="text-sm text-innov-muted">
        {{ $rubric->criteria_count }} {{ $rubric->criteria_count === 1 ? 'criterio' : 'criterios' }}@if ($pending !== null) · {{ $pending[$rubric->id] ?? 0 }} por calificar @endif
    </p>
    <div class="mt-auto flex flex-wrap items-center gap-2">
        <x-portal.button :href="route('portal.rubrics.show', $rubric)" class="max-sm:min-h-11" aria-label="Ver rúbrica {{ $rubric->name }}">Ver rúbrica</x-portal.button>
        @if ($pending !== null)
            <x-portal.button variant="secondary" :href="route('portal.evaluate', ['rubrica' => $rubric->uuid])" class="max-sm:min-h-11" aria-label="Evaluar con {{ $rubric->name }}">Evaluar</x-portal.button>
        @endif
        @can('delete', $rubric)
            <x-portal.button variant="danger-outline" wire:click="askDelete('{{ $rubric->uuid }}')" class="max-sm:min-h-11" aria-label="Eliminar la rúbrica {{ $rubric->name }}"><x-portal.icon name="trash" class="size-3.5" /></x-portal.button>
        @endcan
    </div>
</article>
