<div class="flex h-full min-h-0 flex-col" wire:poll.30s.visible>
    <div class="flex flex-col gap-3 border-b border-innov-line p-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xl font-extrabold">{{ auth()->user()->hasRole('parent') ? 'Mensajes' : 'Chat' }}</h2>
            <x-portal.button size="md" x-data x-on:click="$dispatch('new-chat')" class="max-sm:min-h-11">Nuevo chat</x-portal.button>
        </div>
        <x-portal.search-input label="Buscar" />
        @if (auth()->user()->checkPermissionTo('private_chats.view.all'))
            <a href="{{ route('portal.chat.supervision') }}" wire:navigate class="text-sm font-extrabold text-innov-title underline">Supervisión</a>
        @endif
        @if ($filters)
            <x-portal.filter-pills :filters="$filters" :current="$filter" class="!gap-2" />
        @endif
    </div>

    <ul class="min-h-0 flex-1 overflow-y-auto">
        @forelse ($items as $item)
            @php
                $active = $item['type'] === $activeType && $item['key'] === $activeKey;
                $at = $item['at']?->copy()->timezone(config('innovartec.timezone'));
                $time = $at === null ? '' : ($at->isSameDay(now(config('innovartec.timezone'))) ? $at->format('g:i a') : $at->locale('es')->translatedFormat('j M'));
                // En la conversación abierta ya se está leyendo.
                $unread = $active ? 0 : $item['unread'];
            @endphp
            <li wire:key="chat-{{ $item['type'] }}-{{ $item['key'] }}">
                <a href="{{ $item['url'] ?? route('portal.chat.show', [$item['type'], $item['key']]) }}" wire:navigate @if ($active) aria-current="page" @endif
                    class="flex items-center gap-3 border-b border-innov-line px-3 py-3 hover:bg-innov-lilac aria-[current=page]:bg-innov-lilac">
                    @if ($item['person'])
                        <x-portal.avatar :user="$item['person']" class="size-11 text-lg" />
                    @else
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-innov-purple text-white"><x-portal.icon :name="$item['type'] === 'anuncio' ? 'megaphone' : 'groups'" class="size-6" /></span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline justify-between gap-2">
                            <span class="truncate font-extrabold">{{ $item['name'] }}</span>
                            <span class="shrink-0 text-xs font-medium text-innov-muted">{{ $time }}</span>
                        </span>
                        <span class="block truncate text-xs font-bold text-innov-muted">{{ $item['detail'] }}</span>
                        <span class="flex items-center justify-between gap-2">
                            <span @class(['truncate text-sm', 'font-extrabold' => $unread, 'font-medium text-innov-muted' => ! $unread])>{{ $item['preview'] }}</span>
                            @if ($unread)
                                <span class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-innov-purple px-1.5 text-xs font-extrabold text-white">{{ $unread }}<span class="sr-only"> sin leer</span></span>
                            @endif
                        </span>
                    </span>
                </a>
            </li>
        @empty
            <li class="p-4"><x-portal.empty-state>{{ $q !== '' || $filter !== '' ? 'No hay conversaciones que coincidan.' : 'Todavía no tienes conversaciones.' }}</x-portal.empty-state></li>
        @endforelse
        @if ($hasMore)
            <li class="p-3 text-center"><x-portal.button variant="secondary" wire:click="more">Ver más</x-portal.button></li>
        @endif
    </ul>
</div>
