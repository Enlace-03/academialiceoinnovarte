@php $manages = auth()->user()->checkPermissionTo('library.official.manage'); @endphp
@foreach (['institucional' => ['Documentos institucionales', 'institucionales', 'doc', 'border-innov-orange bg-[#fff6e6]', 'text-innov-orange', 'bg-innov-orange text-innov-ink'], 'pedagogico' => ['Documentos pedagógicos', 'pedagogicos', 'book', 'border-innov-blue bg-[#ecf9ff]', 'text-innov-blue', 'bg-innov-blue-ink text-white']] as $key => [$heading, $slug, $icon, $row, $iconColor, $button])
    @if ($documents[$key] !== [])
        <section class="flex flex-col gap-3.5 rounded-[10px] border border-innov-ink bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-extrabold text-innov-title"><a href="{{ route('portal.documents', $slug) }}" wire:navigate class="hover:underline">{{ $heading }}</a></h2>
                @if ($manages)
                    <x-portal.button size="md" wire:click="uploadOfficial(null, '{{ $key }}')" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Subir documento</x-portal.button>
                @endif
            </div>
            <div class="grid gap-3.5 lg:grid-cols-2">
                @foreach ($documents[$key] as $entry)
                    <div class="flex flex-wrap items-center gap-3 rounded-[10px] border px-4 py-2.5 {{ $row }}">
                        <x-portal.icon :name="$icon" class="size-6 {{ $iconColor }}" />
                        <span class="min-w-0 flex-1 font-extrabold break-words">{{ $entry['title'] }}</span>
                        @if ($entry['item'])
                            <a href="{{ route('portal.library.show', $entry['item']->uuid) }}" wire:navigate aria-label="Abrir {{ $entry['title'] }}" class="inline-flex min-h-11 items-center rounded-[40px] px-4 py-1 text-sm font-extrabold sm:min-h-0 {{ $button }}">Abrir</a>
                        @else
                            <x-portal.button variant="secondary" wire:click="uploadOfficial('{{ $entry['slot'] }}')" class="border-dashed max-sm:min-h-11" aria-label="Subir PDF: {{ $entry['title'] }}">Subir PDF</x-portal.button>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endforeach

@if ($resources !== [])
    <section class="flex flex-col gap-3.5 rounded-[10px] border border-innov-ink bg-white p-5">
        <h2 class="text-xl font-extrabold text-innov-title">Recursos pedagógicos</h2>
        <div class="grid gap-3.5 sm:grid-cols-3">
            @foreach ($resources as $slug => $name)
                <div class="flex flex-col items-start gap-2 rounded-[10px] border border-innov-green bg-innov-green-pale px-4 py-4">
                    <x-portal.icon name="book" class="size-6 text-innov-green" />
                    <span class="font-extrabold">{{ $name }}</span>
                    <a href="{{ route('portal.resources', $slug) }}" wire:navigate aria-label="Abrir {{ $name }}" class="inline-flex min-h-11 items-center rounded-[40px] bg-innov-green px-4 py-1 text-sm font-extrabold sm:min-h-0">Abrir</a>
                </div>
            @endforeach
        </div>
    </section>
@endif
