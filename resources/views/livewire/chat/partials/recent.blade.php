{{-- Las tres conversaciones más recientes, para un escritorio. $chats: filas de ListInboxAction. --}}
<x-portal.card :title="$title" icon="chat" :href="route('portal.chat')">
    @forelse ($chats as $chat)
        <a href="{{ route('portal.chat.show', [$chat['type'], $chat['key']]) }}" wire:navigate class="block min-w-0 rounded-lg hover:bg-innov-bg">
            <span class="flex items-center justify-between gap-2">
                <span class="truncate font-extrabold">{{ $chat['name'] }}</span>
                @if ($chat['unread'])
                    <span class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-innov-purple px-1.5 text-xs font-extrabold text-white">{{ $chat['unread'] }}<span class="sr-only"> sin leer</span></span>
                @endif
            </span>
            <span class="block truncate text-sm font-medium">{{ $chat['preview'] ?: 'Sin mensajes todavía' }}</span>
        </a>
    @empty
        <x-portal.empty-state>Todavía no hay mensajes.</x-portal.empty-state>
    @endforelse
</x-portal.card>
