<div class="relative" wire:poll.30s>
    <button type="button" wire:click="toggle" class="relative block rounded-md p-1 text-innov-purple focus-visible:outline-2 focus-visible:outline-innov-purple"
        aria-label="Notificaciones{{ $unreadCount > 0 ? ', '.$unreadCount.' sin leer' : '' }}">
        <x-portal.icon name="bell" class="size-8 lg:size-10" />
        @if ($unreadCount > 0)
            <span class="absolute -top-1 -right-1 flex size-6 items-center justify-center rounded-full border-2 border-white bg-[#d44344] text-[13px] leading-none font-extrabold text-white" aria-hidden="true">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    @if ($open)
        <x-portal.modal title="Notificaciones" icon="bell" close="$wire.set('open', false)">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1.5 text-sm font-extrabold">
                    @php
                        $filters = ['all' => 'Todas', 'unread' => 'No leídas'];
                        if (! auth()->user()->isStaff()) {
                            $filters += ['agenda' => 'Agenda', 'forum' => 'Foros', 'chat' => 'Chat'];
                        }
                        $filters['dates'] = 'Fechas';
                    @endphp
                    @foreach ($filters as $key => $label)
                        <button type="button" wire:click="setFilter('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                            @class(['rounded-[20px] px-3 py-0.5', 'bg-innov-purple text-white' => $filter === $key, 'bg-innov-bg text-innov-purple' => $filter !== $key])>{{ $label }}</button>
                    @endforeach
                </div>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllAsRead" class="text-sm font-extrabold text-innov-purple hover:underline">Marcar como leídas</button>
                @endif
            </div>

            <div class="max-h-[50vh] divide-y divide-innov-line overflow-y-auto">
                @forelse ($notifications as $notification)
                    <div wire:key="n-{{ $notification->id }}" class="flex items-start gap-1 {{ $notification->read_at ? 'text-innov-muted' : 'bg-innov-bg' }}">
                        <button type="button" wire:click="visit('{{ $notification->id }}')" class="min-w-0 flex-1 px-3 py-2 text-left text-sm">
                            @php $data = $notification->data; @endphp
                            @switch($data['type'] ?? null)
                                @case('submission_deadline_reminder')
                                    Tu entrega de la fase "{{ $data['phase_name'] }}" vence en {{ $data['threshold_days'] }} día(s).
                                    @break
                                @case('school_event_created')
                                    <span class="block font-extrabold">Nuevo evento: {{ $data['title'] }}</span>
                                    {{ $data['date_label'] }} · {{ $data['time_label'] }}
                                    @break
                                @case('school_event_updated')
                                    <span class="block font-extrabold">Cambió de fecha: {{ $data['title'] }}</span>
                                    Ahora: {{ $data['date_label'] }} · {{ $data['time_label'] }}
                                    @break
                                @case('school_event_cancelled')
                                    <span class="block font-extrabold">Se canceló: {{ $data['title'] }}</span>
                                    Era el {{ $data['date_label'] }}
                                    @break
                                @case('school_event_reminder')
                                    <span class="block font-extrabold">Se acerca: {{ $data['title'] }}</span>
                                    Faltan 2 días · {{ $data['date_label'] }} · {{ $data['time_label'] }}
                                    @break
                                @case('agenda_note_received')
                                    <span class="block font-extrabold">{{ $data['title'] }}</span>
                                    {{ $data['message'] }}
                                    @break
                                @case('direct_message_received')
                                    <span class="block font-extrabold">Mensaje nuevo</span>
                                    {{ $data['message'] }}
                                    @break
                                @case('project_closing')
                                    <span class="block font-extrabold">Se acerca el cierre</span>
                                    {{ $data['message'] }}
                                    @break
                                @case('project_published')
                                    <span class="block font-extrabold">Proyecto nuevo: {{ $data['title'] }}</span>
                                    {{ $data['student_name'] ? 'Para '.$data['student_name'] : 'Ya está en Mis proyectos.' }}
                                    @break
                                @case('library_item_approved')
                                    <span class="block font-extrabold">Ya está en la biblioteca: {{ $data['title'] }}</span>
                                    @break
                                @case('library_item_rejected')
                                    <span class="block font-extrabold">Tu recurso necesita cambios: {{ $data['title'] }}</span>
                                    {{ $data['note'] }}
                                    @break
                                @case('forum_reply_received')
                                    {{ $data['author_name'] }} respondió a tu publicación en el foro.
                                    @break
                                @case('evaluation_received')
                                    {{ $data['teacher_name'] }} evaluó tu entrega en "{{ $data['project_title'] }}". Nivel: {{ $data['level_label'] ?? 'sin nivel asignado' }}.
                                    @break
                                @case('private_chat_message_received')
                                    {{ $data['author_name'] }} te escribió en el {{ $data['thread_type'] === 'individual' ? 'chat privado' : 'chat de equipo' }} de "{{ $data['project_title'] }}".
                                    @break
                                @default
                                    @if (($data['format'] ?? null) === 'filament')
                                        <span class="block font-extrabold">{{ $data['title'] ?? 'Aviso' }}</span>
                                        {{ strip_tags((string) ($data['body'] ?? '')) }}
                                    @else
                                        Tienes una notificación nueva.
                                    @endif
                            @endswitch

                            <div class="mt-0.5 text-xs text-innov-muted">{{ $notification->created_at->locale('es')->diffForHumans() }}</div>
                        </button>

                        <button type="button" wire:click="archive('{{ $notification->id }}')" class="shrink-0 px-2 py-2 text-innov-muted hover:text-innov-ink" title="Archivar" aria-label="Archivar notificación">&times;</button>
                    </div>
                @empty
                    <p class="px-3 py-4 text-center text-sm text-innov-muted">
                        {{ $filter === 'unread' ? 'No tienes notificaciones sin leer.' : 'Sin notificaciones todavía.' }}
                    </p>
                @endforelse

                @if ($hasMore)
                    <button type="button" wire:click="loadMore" class="w-full px-3 py-2 text-center text-sm font-extrabold text-innov-purple hover:bg-innov-bg">Cargar más</button>
                @endif
            </div>
        </x-portal.modal>
    @endif
</div>
