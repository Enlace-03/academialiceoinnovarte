@php
    use App\Modules\Community\Support\StaffPostTypes;

    $info = StaffPostTypes::ALL[$post->type];
    $cover = $post->attachments->firstWhere('type', 'cover');
    $material = $post->attachments->where('type', '!=', 'cover');
    $closed = $post->isClosed();
    $state = $post->closingState();
    $meeting = $post->isMeeting();
    $chips = ['open' => 'green', 'closing' => 'yellow', 'closed' => 'gray', 'cancelled' => 'red'];
    $boxes = ['lilac' => 'bg-innov-lilac text-innov-purple', 'blue' => 'bg-innov-blue-soft', 'green' => 'bg-innov-green-soft', 'orange' => 'bg-innov-orange-soft'];
    $noun = $meeting ? 'reunión' : ($post->type === 'aviso' ? 'aviso' : 'foro');
@endphp
<div class="flex flex-col gap-4" x-data x-on:visibilitychange.window="if (! document.hidden) $wire.$refresh()">
    <x-portal.breadcrumb :items="['Foros' => route('portal.forums')]" :current="$post->title" />

    <div class="flex flex-col gap-3 lg:flex-row lg:items-stretch">
        <aside class="hidden w-[220px] shrink-0 flex-col overflow-hidden rounded-[10px] border border-innov-ink bg-white lg:flex">
            <div class="p-2.5">
                <x-portal.search-input model="search" label="Buscar foro" class="!min-h-11 !px-3 [&_input]:!text-sm" />
            </div>
            <ul class="max-h-[560px] overflow-y-auto">
                @foreach ($side as $other)
                    @php $otherInfo = StaffPostTypes::ALL[$other->type]; @endphp
                    <li wire:key="lado-{{ $other->uuid }}">
                        <a href="{{ route('portal.staff-posts.show', $other) }}" wire:navigate @if ($other->is($post)) aria-current="page" @endif
                            class="flex items-center gap-2 border-t border-innov-line px-2.5 py-2 aria-[current=page]:bg-innov-lilac">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $boxes[$otherInfo['tone']] }}"><x-portal.icon :name="$otherInfo['icon']" class="size-4" /></span>
                            <span class="min-w-0">
                                <span class="block truncate text-xs font-extrabold">{{ $other->title }}</span>
                                <span class="block truncate text-[11px] font-medium">{{ $otherInfo['label'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>

        <section class="flex min-w-0 flex-1 flex-col rounded-[10px] border border-innov-ink bg-white">
            <header class="flex flex-col gap-3 border-b border-innov-line p-3">
                <div class="flex gap-4">
                    <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-[10px] {{ $boxes[$info['tone']] }}">
                        @if ($cover)
                            <img src="{{ route('community.attachments.show', $cover) }}" alt="" class="size-full object-cover">
                        @else
                            <x-portal.icon :name="$info['icon']" class="size-8" />
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap gap-2">
                            <x-portal.status-chip :tone="$info['tone']">{{ $info['label'] }}</x-portal.status-chip>
                            <x-portal.status-chip :tone="$chips[$state['key']]">{{ $state['label'] }}</x-portal.status-chip>
                            @if ($manages)
                                <x-portal.status-chip tone="gray">Para: {{ \App\Modules\Community\Support\StaffPostAudience::label($post) }}</x-portal.status-chip>
                            @endif
                        </div>
                        <h1 class="mt-1 text-lg font-extrabold [overflow-wrap:anywhere]">{{ $post->title }}</h1>
                        <p class="whitespace-pre-line text-sm font-medium [overflow-wrap:anywhere]">{{ $post->message }}</p>
                    </div>
                </div>

                @if ($meeting)
                    <dl class="grid gap-1 text-sm font-medium">
                        <div class="flex items-center gap-2"><x-portal.icon name="calendar" class="size-4 text-innov-purple" />
                            <dt class="sr-only">Fecha y hora</dt>
                            <dd>{{ ucfirst($post->meeting_date->locale('es')->translatedFormat('l j \d\e F')) }} · {{ \Illuminate\Support\Carbon::parse($post->meeting_time)->format('g:i a') }}</dd>
                        </div>
                        <div class="flex items-center gap-2"><x-portal.icon :name="$post->meeting_url ? 'link' : 'location'" class="size-4 text-innov-purple" />
                            <dt class="sr-only">{{ $post->meeting_url ? 'Enlace' : 'Lugar' }}</dt>
                            <dd class="min-w-0 [overflow-wrap:anywhere]">{{ $post->meeting_url ? parse_url($post->meeting_url, PHP_URL_HOST) : $post->place }}</dd>
                        </div>
                    </dl>
                @endif

                <x-portal.community-attachments :attachments="$material" />

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-medium text-innov-muted">
                        {{ $closed && $post->cancelled_at === null ? 'Cerró: ' : 'Participan hasta: ' }}{{ ($post->closed_at ?? $post->closes_on)->locale('es')->translatedFormat('j \d\e F') }}
                    </span>
                    <div class="flex flex-wrap gap-2">
                        @if ($meeting && $post->meeting_url && ! $closed && ($manages || $attendance === 'yes'))
                            <x-portal.button :href="$post->meeting_url" :navigate="false" target="_blank" rel="noopener noreferrer" class="max-sm:min-h-11">Unirse</x-portal.button>
                        @endif
                        @can('update', $post)
                            <x-portal.button variant="secondary" wire:click="$set('editing', true)" class="max-sm:min-h-11">Editar</x-portal.button>
                        @endcan
                        @can('delete', $post)
                            <x-portal.button variant="danger-outline" wire:click="ask('delete')" class="max-sm:min-h-11">Eliminar</x-portal.button>
                        @endcan
                        @can('close', $post)
                            @if ($closed)
                                <x-portal.button variant="secondary" wire:click="ask('extend')" class="max-sm:min-h-11">Ampliar fecha</x-portal.button>
                            @else
                                <x-portal.button variant="secondary" wire:click="ask('close')" class="max-sm:min-h-11">Cerrar {{ $noun }}</x-portal.button>
                            @endif
                        @endcan
                        @can('cancel', $post)
                            <x-portal.button variant="danger" wire:click="ask('cancel')" class="max-sm:min-h-11">Cancelar reunión</x-portal.button>
                        @endcan
                    </div>
                </div>

                @if ($canAnswer)
                    <div class="flex flex-wrap items-center gap-2 rounded-[10px] bg-innov-purple-soft p-3">
                        @if ($attendance === null || $showing === 'answer')
                            <span class="text-sm font-extrabold">¿Vas a asistir?</span>
                            <x-portal.button wire:click="answer('yes')" class="max-sm:min-h-11">Confirmar</x-portal.button>
                            <x-portal.button variant="secondary" wire:click="answer('no')" class="max-sm:min-h-11">No puedo asistir</x-portal.button>
                        @else
                            <span class="text-sm font-extrabold" role="status">{{ $attendance === 'yes' ? 'Confirmaste tu asistencia' : 'Avisaste que no puedes asistir' }}</span>
                            <button type="button" wire:click="changeAnswer" class="cursor-pointer text-sm font-extrabold text-innov-title underline max-sm:min-h-11">Cambiar</button>
                        @endif
                    </div>
                @endif

                @if ($manages)
                    @php
                        $tones = ['Asistirán' => 'border-innov-green bg-innov-green-soft', 'No asistirán' => 'border-innov-red bg-innov-red-soft', 'Leído' => 'border-innov-green bg-innov-green-soft'];
                    @endphp
                    <div class="grid gap-2 {{ $meeting ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
                        @foreach ($stats as $group => $names)
                            <button type="button" wire:key="grupo-{{ $loop->index }}" wire:click="toggleNames('{{ $group }}')" aria-expanded="{{ $showing === $group ? 'true' : 'false' }}"
                                class="flex min-h-11 cursor-pointer items-center justify-between rounded-[10px] border px-3 text-sm font-extrabold {{ $tones[$group] ?? 'border-innov-muted bg-innov-bg' }}">
                                <span>{{ $group === 'Leído' ? 'Lo leyeron' : $group }}</span><span class="text-lg">{{ $names->count() }}</span>
                            </button>
                        @endforeach
                    </div>
                    @if (isset($stats[$showing]))
                        <ul class="flex flex-wrap gap-2 text-sm font-medium" aria-label="{{ $showing }}">
                            @forelse ($stats[$showing] as $name)
                                <li class="rounded-[40px] bg-innov-lilac px-3 py-1">{{ $name }}</li>
                            @empty
                                <li>Nadie.</li>
                            @endforelse
                        </ul>
                    @endif
                @endif
            </header>

            <div class="flex flex-1 flex-col gap-3 p-3" aria-live="polite">
                <h2 class="text-sm font-extrabold text-innov-purple">Respuestas</h2>
                @if ($hasOlder)
                    <x-portal.button variant="secondary" wire:click="showOlder" class="self-center max-sm:min-h-11">Ver anteriores</x-portal.button>
                @endif
                @forelse ($replies as $reply)
                    <div class="flex flex-col gap-2" wire:key="resp-{{ $reply->id }}">
                        <x-portal.reply :item="$reply" :can-reply="$canReply" :can-hide="$manages" :attachments="$reply->attachments" />
                        @foreach ($reply->replies as $child)
                            <x-portal.reply :item="$child" :root="$reply->id" :can-reply="$canReply" :can-hide="$manages" :attachments="$child->attachments" class="ml-10" wire:key="resp-{{ $child->id }}" />
                        @endforeach
                        @if ($replyingTo === $reply->id)
                            <form wire:submit="sendReply" class="ml-10 flex flex-col gap-2">
                                <label class="sr-only" for="respuesta-{{ $reply->id }}">Tu respuesta</label>
                                <textarea id="respuesta-{{ $reply->id }}" wire:model="replyContent" rows="2" maxlength="2000" class="w-full rounded-[10px] border border-innov-muted px-3 py-2 text-sm font-medium"></textarea>
                                @error('replyContent') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
                                @error('parent_reply_id') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
                                <div class="flex justify-end gap-2">
                                    <x-portal.button variant="secondary" wire:click="cancelReply" class="max-sm:min-h-11">Cancelar</x-portal.button>
                                    <x-portal.button type="submit" class="max-sm:min-h-11">Responder</x-portal.button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <x-portal.empty-state>Todavía no hay respuestas.</x-portal.empty-state>
                @endforelse
            </div>

            @if ($canReply)
                <x-portal.reply-box :links="false" :uploads="$uploads" />
            @else
                <p class="border-t border-innov-line bg-innov-purple-soft p-4 text-center text-sm font-extrabold">{{ $post->cancelled_at ? 'Esta reunión se canceló.' : 'Este foro ya cerró. Puedes leer las respuestas.' }}</p>
            @endif
        </section>
    </div>

    @if ($editing)
        <livewire:community.staff-post-form :post-uuid="$post->uuid" :key="'editar-'.$post->uuid" />
    @elseif ($confirming === 'close')
        <x-portal.confirm :title="'¿Cerrar '.($meeting ? 'esta reunión' : 'este '.$noun).'?'" icon="alert" :subject="$post->title" :kind="$info['label']" :danger="false"
            message="Ya nadie podrá responder, pero todos podrán leer lo que se escribió. Puedes ampliar la fecha si lo necesitas." confirm="closePost" cancel="cancelAsk" :confirm-label="'Sí, cerrar '.$noun" />
    @elseif ($confirming === 'delete')
        <x-portal.confirm :title="'¿Eliminar '.($meeting ? 'esta reunión' : 'este '.$noun).'?'" :subject="$post->title" :kind="$info['label']"
            message="Dejará de verse para quienes la reciben, junto con sus respuestas." confirm="deletePost" cancel="cancelAsk" confirm-label="Sí, eliminar" />
    @elseif ($confirming === 'cancel')
        <x-portal.confirm title="¿Cancelar esta reunión?" :subject="$post->title" :kind="$info['label']"
            message="Quienes la reciben tendrán un aviso y la reunión saldrá del calendario. Esta acción no se puede deshacer." confirm="cancelMeeting" cancel="cancelAsk" cancel-label="Volver" confirm-label="Sí, cancelar reunión" />
    @elseif ($confirming === 'extend')
        <x-portal.modal title="Ampliar fecha" icon="calendar" close="$wire.cancelAsk()">
            <label for="nueva-fecha" class="text-base font-extrabold">Pueden participar hasta</label>
            <input id="nueva-fecha" type="date" wire:model="newDate" min="{{ $today }}" @if ($meeting) max="{{ $post->meeting_date->toDateString() }}" @endif class="min-h-11 rounded-[10px] border border-innov-muted px-3">
            @error('newDate') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
            @error('closes_on') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" wire:click="cancelAsk" class="max-sm:min-h-11">Cancelar</x-portal.button>
                <x-portal.button size="md" wire:click="extend" class="max-sm:min-h-11">Ampliar</x-portal.button>
            </div>
        </x-portal.modal>
    @elseif ($hiding)
        <x-portal.confirm title="¿Eliminar esta respuesta?" :subject="$hiding->user->name" :kind="\Illuminate\Support\Str::limit((string) $hiding->content, 120)"
            message="La respuesta dejará de aparecer." confirm="hideReply" cancel="cancelAsk" confirm-label="Sí, eliminar" />
    @endif
</div>
