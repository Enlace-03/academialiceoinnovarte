@php
    use App\Modules\Community\Support\ForumKinds;
    use App\Modules\Community\Support\ForumListing;
@endphp
<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold">Mesas interactivas</h1>
            <p class="text-sm font-medium">Espacios abiertos para que toda la comunidad participe, comparta ideas y resuelva retos.</p>
        </div>
        @if ($canCreate)
            <x-portal.button size="md" wire:click="$set('creating', true)" class="!py-[5px] max-sm:min-h-11">
                <x-portal.icon name="plus" class="mr-2 size-4" /> Crear mesa interactiva
            </x-portal.button>
        @endif
    </div>

    @if ($first)
        <livewire:community.forum-show :thread="$first" :embedded="true" :key="'mesa-'.$first->uuid.$current" />
    @else
        <x-portal.filter-pills :filters="$filters" :current="$current" />

        <div class="flex flex-col gap-3">
            @foreach ($tables as $table)
                @php
                    $info = ForumKinds::describe($table->kind, $table->category);
                    $cover = $table->attachments->firstWhere('type', 'cover');
                    $boxes = ['lilac' => 'bg-innov-lilac text-innov-purple', 'blue' => 'bg-innov-blue-soft', 'green' => 'bg-innov-green-soft', 'orange' => 'bg-innov-orange-soft'];
                    $state = $table->closingState();
                    $url = route('portal.tables.show', [$table, 'ver' => $current]);
                @endphp
                <article wire:key="mesa-{{ $table->uuid }}" class="flex gap-4 rounded-[10px] border border-innov-ink bg-white p-4 max-sm:flex-col">
                    <div class="flex size-[104px] shrink-0 items-center justify-center overflow-hidden rounded-[10px] {{ $boxes[$info['tone']] }}">
                        @if ($cover)
                            <img src="{{ route('community.attachments.show', $cover) }}" alt="" class="size-full object-cover" loading="lazy">
                        @else
                            <x-portal.icon name="groups" class="size-10" />
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-portal.status-chip :tone="$info['tone']">{{ $info['label'] }}</x-portal.status-chip>
                            <x-portal.status-chip :tone="['open' => 'green', 'closing' => 'yellow'][$state['key']] ?? 'gray'">{{ $state['key'] === 'open' ? 'Abierta' : ($state['key'] === 'closed' ? 'Cerrada' : $state['label']) }}</x-portal.status-chip>
                        </div>
                        <h2 class="text-lg font-extrabold [overflow-wrap:anywhere]">{{ $table->title }}</h2>
                        <p class="line-clamp-2 text-sm font-medium">{{ $table->description }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="flex flex-wrap gap-x-4 text-sm font-medium">
                                <span>{{ $table->creator?->name }}</span>
                                <span>{{ ForumListing::audienceLabel($table) }}</span>
                                <span>{{ $table->posts_count }} {{ $table->posts_count === 1 ? 'aporte' : 'aportes' }}</span>
                            </p>
                            <x-portal.button :href="$url" class="max-sm:min-h-11">{{ $table->isClosed() ? 'Ver aportes' : 'Participar' }}</x-portal.button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($tables->isEmpty())
            <x-portal.empty-state>{{ $current === 'abiertas' ? 'Todavía no hay mesas abiertas.' : 'No hay mesas cerradas.' }}</x-portal.empty-state>
        @elseif ($total > $tables->count())
            <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
        @endif
    @endif

    @if ($creating)
        <livewire:community.forum-thread-form :table="true" :key="'nueva-mesa'" />
    @endif
</div>
