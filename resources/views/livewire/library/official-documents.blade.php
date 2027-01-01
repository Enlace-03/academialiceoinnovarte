@php
    $institutional = $section === 'institucional';
    $card = $institutional ? 'border-innov-orange bg-[#fff6e6]' : 'border-innov-blue bg-[#ecf9ff]';
    $iconColor = $institutional ? 'text-innov-orange' : 'text-innov-blue';
    $button = $institutional ? 'bg-innov-orange text-innov-ink' : 'bg-innov-blue-ink text-white';
    $heading = $institutional ? 'Documentos institucionales' : 'Documentos pedagógicos';
@endphp
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-portal.breadcrumb :items="['Biblioteca digital' => route('portal.library')]" :current="$heading" />
        @can('manageOfficial', \App\Modules\Library\Models\LibraryItem::class)
            <x-portal.button size="md" wire:click="uploadOfficial(null, '{{ $section }}')" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Subir documento</x-portal.button>
        @endcan
    </div>
    <p class="text-base font-medium">Documentos que orientan la institución. Los directivos los actualizan.</p>
    @include('livewire.library.notice')

    <div class="grid gap-5 md:grid-cols-2">
        @forelse ($entries as $entry)
            <div class="flex min-h-[140px] gap-4 rounded-[10px] border p-4 {{ $card }}" wire:key="d-{{ $entry['item']?->id ?? $entry['slot'] }}">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-[10px] bg-white {{ $iconColor }}"><x-portal.icon :name="$institutional ? 'doc' : 'book'" class="size-6" /></span>
                <div class="flex min-w-0 flex-1 flex-col items-start gap-1">
                    <h2 class="text-lg font-extrabold break-words">{{ $entry['title'] }}</h2>
                    @if ($entry['description'])
                        <p class="text-sm font-medium break-words">{{ $entry['description'] }}</p>
                    @endif
                    <div class="mt-auto">
                        @if ($entry['item'])
                            <a href="{{ route('portal.library.show', $entry['item']->uuid) }}" wire:navigate aria-label="Abrir PDF: {{ $entry['title'] }}" class="inline-flex min-h-11 items-center rounded-[40px] px-4 py-1 text-sm font-extrabold sm:min-h-0 {{ $button }}">Abrir PDF</a>
                        @else
                            <x-portal.button variant="secondary" wire:click="uploadOfficial('{{ $entry['slot'] }}')" class="border-dashed max-sm:min-h-11" aria-label="Subir PDF: {{ $entry['title'] }}">Subir PDF</x-portal.button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <x-portal.empty-state>Todavía no hay documentos.</x-portal.empty-state>
        @endforelse
    </div>

    @include('livewire.library.partials-windows')
</div>
