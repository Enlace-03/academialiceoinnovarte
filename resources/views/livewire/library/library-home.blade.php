<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-extrabold text-innov-title">Biblioteca digital</h1>
        @can('create', \App\Modules\Library\Models\LibraryItem::class)
            <x-portal.button size="md" wire:click="create" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Subir recurso</x-portal.button>
        @endcan
    </div>

    @include('livewire.library.notice')
    @include('livewire.library.review-banner')

    <x-portal.search-input label="Buscar en la biblioteca" />

    @if ($results !== null)
        @forelse ($results as $item)
            <x-portal.library-row :item="$item" :viewer="auth()->user()" wire:key="i-{{ $item->id }}" />
        @empty
            <x-portal.empty-state>No encontramos recursos con “{{ $search }}”.</x-portal.empty-state>
        @endforelse
        @if ($results->total() > $results->count())
            <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
        @endif
    @else
        <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($types as $type)
                <a href="{{ route('portal.library.list', $type['slug']) }}" wire:navigate
                    class="flex h-[150px] flex-col items-center justify-center gap-2 rounded-[10px] border last:max-sm:col-span-2 {{ $type['tile'] }} focus-visible:outline-2 focus-visible:outline-innov-purple">
                    <x-portal.icon :name="$type['icon']" class="size-9 {{ $type['text'] }}" />
                    <span class="text-xl font-extrabold">{{ $type['plural'] }}</span>
                    <span class="rounded-[40px] px-5 py-1 text-sm font-extrabold {{ $type['button'] }}">Ver más</span>
                </a>
            @endforeach
        </div>

        @include('livewire.library.home-official')
    @endif

    @include('livewire.library.partials-windows')
</div>
