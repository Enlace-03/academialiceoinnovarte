<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-extrabold text-innov-title">Sistema de evaluación</h1>
        @can('viewAny', \App\Modules\Assessment\Models\Rubric::class)
            <x-portal.button variant="secondary" size="md" :href="route('portal.rubrics')" class="max-sm:min-h-11">Ver rúbricas</x-portal.button>
        @endcan
    </div>
    @include('livewire.library.notice')

    @if ($item)
        <x-portal.pdf-viewer :url="route('library.file', $item->uuid)" :name="$item->original_filename" wire:key="sie-{{ $item->updated_at?->timestamp }}">
            <x-portal.library-actions :item="$item" />
            <x-portal.button :href="route('library.file', $item->uuid).'?descargar=1'" :navigate="false" size="md" class="gap-2 max-sm:min-h-11"><x-portal.icon name="download" class="size-4" /> Descargar</x-portal.button>
        </x-portal.pdf-viewer>
    @else
        <div class="flex flex-col items-center gap-3 rounded-[10px] border border-innov-ink bg-white p-8 text-center">
            <x-portal.icon name="file" class="size-12 text-innov-purple" />
            <p class="text-base font-medium">Todavía no hay PDF del sistema institucional de evaluación. Súbelo para que toda la institución pueda consultarlo.</p>
            <x-portal.button size="md" wire:click="uploadOfficial('sie')" class="max-sm:min-h-11">Subir PDF</x-portal.button>
        </div>
    @endif

    @include('livewire.library.partials-windows')
</div>
