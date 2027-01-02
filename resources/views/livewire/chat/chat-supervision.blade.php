<div class="flex flex-col gap-4">
    <x-portal.button variant="secondary" :href="$chat === null ? route('portal.chat') : route('portal.chat.supervision')" class="max-sm:min-h-11">
        &larr; {{ $chat === null ? 'Volver al chat' : 'Volver a la lista' }}
    </x-portal.button>

    @if ($chat === null)
        <h1 class="text-2xl font-extrabold">Supervisión de conversaciones</h1>
        <p class="text-sm font-medium text-innov-muted">Conversaciones en las que participa un estudiante. Solo lectura; cada conversación que abras queda registrada.</p>
        <x-portal.search-input label="Buscar por nombre o proyecto" />
        <ul class="overflow-hidden rounded-[10px] border border-innov-line bg-white">
            @forelse ($rows as $row)
                <li wire:key="s-{{ $row['type'] }}-{{ $row['key'] }}">
                    <a href="{{ route('portal.chat.supervision.show', [$row['type'], $row['key']]) }}" wire:navigate class="flex flex-wrap items-baseline justify-between gap-2 border-b border-innov-line px-4 py-3 hover:bg-innov-lilac">
                        <span class="min-w-0">
                            <span class="block font-extrabold [overflow-wrap:anywhere]">{{ $row['name'] }}</span>
                            <span class="block text-xs font-bold text-innov-muted">{{ $row['detail'] }}</span>
                        </span>
                        <span class="text-xs font-medium text-innov-muted">{{ $row['at']?->copy()->timezone(config('innovartec.timezone'))->locale('es')->translatedFormat('j M, g:i a') }}</span>
                    </a>
                </li>
            @empty
                <li class="p-4"><x-portal.empty-state>No hay conversaciones.</x-portal.empty-state></li>
            @endforelse
        </ul>
        @if ($hasMore)
            <x-portal.button variant="secondary" wire:click="more" class="self-center">Ver más</x-portal.button>
        @endif
    @else
        <h1 class="text-xl font-extrabold [overflow-wrap:anywhere]">{{ $title }}</h1>
        <p class="text-sm font-bold text-innov-muted">Solo lectura.</p>
        <div class="flex flex-col gap-2 rounded-[10px] border border-innov-line bg-white p-4">
            @forelse ($messages as $message)
                @include('livewire.chat.partials.bubble', ['mine' => false, 'showName' => true])
            @empty
                <x-portal.empty-state>Todavía no hay mensajes.</x-portal.empty-state>
            @endforelse
        </div>
    @endif
</div>
