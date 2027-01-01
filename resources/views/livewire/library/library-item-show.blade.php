@php
    $viewer = auth()->user();
    $fileUrl = $item->file_path ? route('library.file', $item->uuid) : null;
    $date = $item->created_at->timezone('America/Bogota')->translatedFormat('j \d\e F \d\e Y');
@endphp
<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="match (true) {
        $item->section === 'meta' => ['Metas de aprendizaje' => route('portal.goals')],
        $item->isOfficial() => ['Biblioteca digital' => route('portal.library')],
        default => ['Biblioteca digital' => route('portal.library'), $info['plural'] => route('portal.library.list', $info['slug'])],
    }" :current="$item->title" />

    @include('livewire.library.notice')
    @error('review') <p role="alert" class="rounded-[10px] border border-innov-red bg-innov-red-soft px-4 py-3 text-base font-extrabold">{{ $message }}</p> @enderror

    @if ($item->status === \App\Modules\Library\Models\LibraryItem::REJECTED)
        <p class="rounded-[10px] border border-innov-red bg-innov-red-soft px-4 py-3 text-base font-medium"><strong>No aprobado.</strong> {{ $item->review_note }}</p>
    @elseif ($item->status === \App\Modules\Library\Models\LibraryItem::IN_REVIEW)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-innov-yellow-ink bg-white px-4 py-3">
            <p class="text-base font-extrabold">En revisión: todavía no lo ven los demás.</p>
            @can('review', $item)
                <div class="flex flex-wrap gap-3">
                    <x-portal.button variant="danger-outline" size="md" wire:click="$set('rejecting', true)" class="max-sm:min-h-11">No aprobar</x-portal.button>
                    <x-portal.button size="md" wire:click="approve" wire:loading.attr="disabled" class="max-sm:min-h-11">Aprobar y publicar</x-portal.button>
                </div>
            @endcan
        </div>
    @endif

    @if ($item->type === 'documento' && $item->isPdf())
        <x-portal.pdf-viewer :url="$fileUrl" :name="$item->fileNameFor($viewer)" wire:key="pdf-{{ $item->id }}-{{ $item->updated_at?->timestamp }}">
            <x-portal.library-actions :item="$item" />
            <x-portal.button :href="$fileUrl.'?descargar=1'" :navigate="false" size="md" class="gap-2 max-sm:min-h-11"><x-portal.icon name="download" class="size-4" /> Descargar</x-portal.button>
        </x-portal.pdf-viewer>
    @elseif ($item->type === 'documento')
        <div class="flex flex-col items-center gap-3 rounded-[10px] border border-innov-ink bg-white p-8 text-center">
            <x-portal.icon name="doc" class="size-14 text-innov-orange" />
            <p class="text-lg font-extrabold break-all">{{ $item->fileNameFor($viewer) }}</p>
            <p class="text-base font-medium">Este tipo de archivo se abre en tu equipo.</p>
        </div>
    @elseif ($item->type === 'video')
        <x-youtube-embed :url="$item->url" class="!rounded-[10px]" />
        <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="w-fit text-base font-extrabold text-innov-purple underline">Ver en YouTube</a>
    @elseif ($item->type === 'cancion')
        <x-portal.audio-player :src="$fileUrl" :title="$item->title" :performer="$item->performer" :previous="$neighbors['previous']" :next="$neighbors['next']" wire:key="audio-{{ $item->id }}" />
        @if ($item->lyrics)
            <section class="rounded-[10px] border border-innov-ink bg-white p-5">
                <h2 class="text-xl font-extrabold">Letra</h2>
                <p class="mt-2 text-base font-medium whitespace-pre-line break-words">{{ $item->lyrics }}</p>
            </section>
        @endif
    @elseif ($item->type === 'imagen')
        <x-portal.image-viewer :src="$fileUrl" :alt="$item->title" wire:key="img-{{ $item->id }}-{{ $item->updated_at?->timestamp }}" />
    @elseif ($item->type === 'link')
        <div class="flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-5" x-data="{ copied: false }">
            <div class="flex items-center gap-3">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-[10px] bg-innov-red-soft text-innov-red"><x-portal.icon name="link" class="size-6" /></span>
                <div class="min-w-0">
                    <p class="text-xl font-extrabold break-words">{{ $item->host() }}</p>
                    <p class="text-base font-medium break-all">{{ $item->url }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-portal.button variant="secondary" size="md" data-url="{{ $item->url }}" x-on:click="navigator.clipboard.writeText($el.dataset.url).then(() => copied = true)" class="gap-2 max-sm:min-h-11">
                    <x-portal.icon name="copy" class="size-4" /> <span x-text="copied ? 'Link copiado' : 'Copiar link'" aria-live="polite">Copiar link</span>
                </x-portal.button>
                <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-2 rounded-[40px] bg-innov-title px-5 py-2 text-base font-extrabold text-white sm:min-h-0">
                    <x-portal.icon name="external" class="size-4" /> Abrir link
                </a>
            </div>
            <p class="text-sm font-medium text-innov-muted">El link se abre en otra pestaña. InnovArTec queda abierto en esta.</p>
        </div>
    @endif

    <section class="flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-5">
        <h1 class="flex flex-wrap items-center gap-2 text-2xl font-extrabold break-words">{{ $item->title }} <x-portal.library-status :item="$item" /></h1>
        <p class="text-base font-medium">Subido por: {{ $item->authorLabel($viewer) }}@if ($viewer->checkPermissionTo('library.review') && $item->author_kind === 'estudiante' && $item->createdBy?->schoolGrade) · {{ $item->createdBy->schoolGrade->name }}@endif · {{ $date }}</p>
        @if ($item->performer)
            <p class="text-base font-medium">Autor e intérprete: {{ $item->performer }}</p>
        @endif
        @if ($item->description)
            <p class="text-base font-medium whitespace-pre-line break-words">{{ $item->description }}</p>
        @endif
        <div @class(['flex flex-wrap items-center justify-end gap-3', 'hidden' => $item->isPdf()])>
            <x-portal.library-actions :item="$item" full />
            @if ($fileUrl)
                <x-portal.button :href="$fileUrl.'?descargar=1'" :navigate="false" size="md" class="gap-2 max-sm:min-h-11"><x-portal.icon name="download" class="size-4" /> Descargar</x-portal.button>
            @endif
        </div>
    </section>

    @if ($rejecting)
        <x-portal.modal title="¿Qué debe cambiar?" icon="pencil" close="$wire.set('rejecting', false)">
            <form wire:submit="reject" class="flex flex-col gap-3">
                <label for="nota" class="sr-only">Qué debe cambiar</label>
                <textarea id="nota" wire:model="note" maxlength="300" class="h-[110px] w-full rounded-[10px] border border-innov-muted px-3.5 py-2 text-base font-medium"></textarea>
                @error('note') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
                <div class="flex flex-wrap justify-end gap-3">
                    <x-portal.button variant="secondary" size="md" wire:click="$set('rejecting', false)" class="max-sm:min-h-11">Cancelar</x-portal.button>
                    <x-portal.button type="submit" variant="danger" size="md" wire:loading.attr="disabled" class="max-sm:min-h-11">No aprobar</x-portal.button>
                </div>
            </form>
        </x-portal.modal>
    @endif

    @include('livewire.library.partials-windows', ['defaultType' => $item->type])
</div>
