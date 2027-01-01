<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-portal.breadcrumb :items="['Biblioteca digital' => route('portal.library')]" :current="$info['plural']" />
        @can('create', \App\Modules\Library\Models\LibraryItem::class)
            <x-portal.button size="md" wire:click="create" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Subir recurso</x-portal.button>
        @endcan
    </div>

    @include('livewire.library.notice')
    @include('livewire.library.review-banner')

    <x-portal.search-input :label="$info['search']" />

    <div class="flex gap-3 overflow-x-auto pb-1" role="group" aria-label="Filtrar">
        @foreach ($filterOptions as $key => $label)
            <button type="button" wire:click="setFrom('{{ $key }}')" aria-pressed="{{ $from === $key ? 'true' : 'false' }}"
                class="min-h-11 shrink-0 cursor-pointer rounded-[40px] border border-innov-purple px-5 py-1.5 text-sm font-extrabold text-innov-purple aria-pressed:bg-innov-title aria-pressed:text-white sm:min-h-0">{{ $label }}</button>
        @endforeach
    </div>

    @if ($items->isEmpty())
        <x-portal.empty-state>
            @if ($search !== '')
                No encontramos recursos con “{{ $search }}”.
            @else
                {{ $from === 'mios' ? $info['emptyOwn'] : $info['empty'] }}
            @endif
        </x-portal.empty-state>
    @elseif ($type === 'imagen')
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                <x-portal.library-image-card :item="$item" :viewer="auth()->user()" wire:key="i-{{ $item->id }}" />
            @endforeach
        </div>
    @else
        <div class="flex flex-col gap-5">
            @foreach ($items as $item)
                <x-portal.library-row :item="$item" :viewer="auth()->user()" wire:key="i-{{ $item->id }}" />
            @endforeach
        </div>
    @endif

    @if ($items->total() > $items->count())
        <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
    @endif

    @include('livewire.library.partials-windows', ['defaultType' => $type])
</div>
