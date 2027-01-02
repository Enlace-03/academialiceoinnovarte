<div>
    <h1 class="sr-only">Chat</h1>

    <livewire:chat.new-chat :con="$with" />

    <div class="grid h-[calc(100dvh-11.5rem)] min-h-[26rem] overflow-hidden rounded-[14px] border border-innov-line bg-white lg:grid-cols-[280px_minmax(0,1fr)] xl:grid-cols-[340px_minmax(0,1fr)]">
        {{-- En celular se ve la lista o la conversación, nunca las dos. --}}
        <aside @class(['min-h-0 lg:block lg:border-r lg:border-innov-line', 'hidden' => $open !== null])>
            <livewire:chat.chat-list :active-type="$type" :active-key="$key" />
        </aside>

        <section @class(['min-h-0 min-w-0 flex-col lg:flex', 'flex' => $open !== null, 'hidden' => $open === null])>
            @if ($open === null)
                <div class="m-auto p-6 text-center"><x-portal.empty-state>Elige una conversación.</x-portal.empty-state></div>
            @else
                <header class="flex items-center gap-3 border-b border-innov-line p-3">
                    <a href="{{ route('portal.chat') }}" wire:navigate aria-label="Volver a las conversaciones" class="flex size-11 shrink-0 items-center justify-center rounded-full text-2xl hover:bg-innov-lilac lg:hidden">&larr;</a>
                    @if ($open['person'])
                        <x-portal.avatar :user="$open['person']" class="size-11 text-lg" />
                    @endif
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-lg font-extrabold">{{ $open['name'] }}</h2>
                        <p class="truncate text-xs font-bold text-innov-muted">{{ $open['detail'] }}</p>
                    </div>
                    @if ($postTarget)
                        <div class="flex shrink-0 flex-col gap-1 sm:flex-row sm:gap-2">
                            <x-portal.button variant="secondary" wire:click="openPost('aviso')" class="max-sm:min-h-11">Enviar anuncio</x-portal.button>
                            <x-portal.button variant="secondary" wire:click="openPost('reunion_virtual')" class="max-sm:min-h-11">Programar reunión</x-portal.button>
                        </div>
                    @endif
                </header>

                @if ($compose !== '' && $postTarget)
                    <livewire:community.staff-post-form :windowed="true" :pre-type="$compose" :pre-audience="$postTarget['audience']" :targets="$postTarget['targets']" :key="'publicar-'.$compose" />
                @endif

                <div wire:poll.10s.visible class="flex min-h-0 flex-1 flex-col-reverse overflow-y-auto p-4" aria-live="polite">
                    <div class="flex flex-col gap-2">
                        @if ($hasOlder)
                            <div class="text-center"><x-portal.button variant="secondary" wire:click="older">Ver anteriores</x-portal.button></div>
                        @endif
                        @forelse ($days as $day => $messages)
                            <p class="my-2 text-center text-xs font-extrabold text-innov-muted">{{ \Illuminate\Support\Carbon::parse($day)->locale('es')->translatedFormat('j \d\e F') }}</p>
                            @foreach ($messages as $message)
                                @if ($message instanceof \App\Modules\Community\Models\StaffPost)
                                    <div wire:key="card-{{ $message->uuid }}" @class(['w-full max-w-md', 'self-end' => $message->created_by_user_id === auth()->id(), 'self-start' => $message->created_by_user_id !== auth()->id()])>
                                        @include('livewire.community.partials.staff-post-card', ['post' => $message, 'managesPosts' => $managesPosts, 'deletable' => false])
                                    </div>
                                    @continue
                                @endif
                                @php $mine = $message->user_id === auth()->id(); @endphp
                                <div wire:key="m-{{ $message->id }}" @class(['flex max-w-[85%] flex-col gap-1 sm:max-w-[70%]', 'items-end self-end' => $mine, 'items-start self-start' => ! $mine])>
                                    @if (! $mine && $type !== 'persona')
                                        <span class="text-xs font-extrabold text-innov-title">{{ $message->user->name }}</span>
                                    @endif
                                    <div @class(['max-w-full rounded-[14px] px-3 py-2', 'bg-innov-lilac' => $mine, 'bg-[#f0f0f0]' => ! $mine, 'opacity-60' => $message->is_hidden])>
                                        @if ($message->content !== null && $message->content !== '')
                                            <p class="text-sm font-medium whitespace-pre-line [overflow-wrap:anywhere]">{{ \App\Modules\Community\Support\MessageText::html($message->content) }}</p>
                                        @endif
                                        <x-portal.community-attachments :attachments="$message->attachments" class="mt-1" />
                                    </div>
                                    <span class="flex items-center gap-2 text-[11px] font-medium text-innov-muted">
                                        {{ $message->created_at->copy()->timezone(config('innovartec.timezone'))->format('g:i a') }}
                                        @if ($message->is_hidden)
                                            <span class="font-extrabold text-innov-red">Oculto</span>
                                        @elseif ($moderates)
                                            <button type="button" wire:click="hide({{ $message->id }})" wire:confirm="¿Ocultar este mensaje?" class="cursor-pointer underline">Ocultar</button>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        @empty
                            <x-portal.empty-state class="text-center">Todavía no hay mensajes.</x-portal.empty-state>
                        @endforelse
                    </div>
                </div>

                @if ($supervised)
                    <p class="border-t border-innov-line px-3 py-1 text-center text-xs font-medium text-innov-muted">Rectoría y coordinación pueden leer esta conversación.</p>
                @endif
                @if ($writes)
                    <div x-data x-init="$nextTick(() => $el.querySelector('textarea')?.focus({ preventScroll: true }))">
                        <x-portal.reply-box placeholder="Escribe un mensaje" submit="Enviar" :links="false" :uploads="$uploads" />
                    </div>
                @else
                    <p class="border-t border-innov-line p-4 text-center text-sm font-bold text-innov-muted">
                        {{ $type === 'persona' ? 'Ya no pueden escribirse por este chat.' : 'Solo lectura.' }}
                    </p>
                @endif
            @endif
        </section>
    </div>
</div>
