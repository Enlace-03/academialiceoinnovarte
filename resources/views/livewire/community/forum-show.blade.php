@php
    use App\Modules\Community\Support\ForumKinds;
    use App\Modules\Community\Support\ForumListing;

    $info = ForumKinds::describe($thread->kind, $thread->category);
    $cover = $thread->attachments->firstWhere('type', 'cover');
    $material = $thread->attachments->where('type', '!=', 'cover');
    $closed = $thread->isClosed();
    $state = $thread->closingState();
    $chips = ['open' => 'green', 'closing' => 'yellow', 'closed' => 'gray', 'cancelled' => 'red'];
    $boxes = ['lilac' => 'bg-innov-lilac text-innov-purple', 'blue' => 'bg-innov-blue-soft', 'green' => 'bg-innov-green-soft', 'orange' => 'bg-innov-orange-soft'];
    $index = $tables ? 'portal.tables' : 'portal.forums';
    $show = $tables ? 'portal.tables.show' : 'portal.forums.show';
@endphp
<div class="flex flex-col gap-4" x-data x-on:visibilitychange.window="if (! document.hidden) $wire.$refresh()">
    @unless ($embedded)
        <x-portal.breadcrumb :items="[$tables ? 'Mesas interactivas' : 'Foros' => route($index, ['ver' => $current])]" :current="$thread->title" />
    @endunless

    <div class="flex flex-col gap-3 lg:flex-row lg:items-stretch">
        <aside class="{{ $embedded ? 'flex' : 'hidden lg:flex' }} w-full shrink-0 flex-col overflow-hidden rounded-[10px] border border-innov-ink bg-white lg:w-[220px]">
            <div class="flex flex-col gap-2 p-2.5">
                <x-portal.search-input model="search" :label="$tables ? 'Buscar mesa' : 'Buscar foro'" class="!min-h-11 !px-3 [&_input]:!text-sm" />
                @if ($tables)
                    <div class="flex gap-2">
                        @foreach ($filters as $key => $text)
                            <button type="button" wire:click="$set('filter', '{{ $key }}')" aria-pressed="{{ $current === $key ? 'true' : 'false' }}" class="min-h-11 cursor-pointer rounded-[40px] border border-innov-title px-3 text-xs font-extrabold text-innov-title aria-pressed:bg-innov-title aria-pressed:text-white lg:min-h-8">{{ $text }}</button>
                        @endforeach
                    </div>
                @endif
            </div>
            <ul class="max-h-[560px] overflow-y-auto">
                @forelse ($side as $other)
                    @php $otherInfo = ForumKinds::describe($other->kind, $other->category); @endphp
                    <li wire:key="lado-{{ $other->uuid }}">
                        <a href="{{ route($show, [$other, 'ver' => $current]) }}" wire:navigate @if ($other->is($thread)) aria-current="page" @endif
                            class="flex items-center gap-2 border-t border-innov-line px-2.5 py-2 aria-[current=page]:bg-innov-lilac">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $boxes[$otherInfo['tone']] }}"><x-portal.icon :name="$otherInfo['icon']" class="size-4" /></span>
                            <span class="min-w-0">
                                <span class="block truncate text-xs font-extrabold">{{ $other->title }}</span>
                                <span class="block truncate text-[11px] font-medium">{{ $tables ? ForumListing::audienceLabel($other) : $otherInfo['label'] }}</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="p-3"><x-portal.empty-state>Nada para mostrar.</x-portal.empty-state></li>
                @endforelse
            </ul>
        </aside>

        <section class="{{ $embedded ? 'hidden lg:flex' : 'flex' }} min-w-0 flex-1 flex-col rounded-[10px] border border-innov-ink bg-white">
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
                        </div>
                        <{{ $embedded ? 'h2' : 'h1' }} class="mt-1 text-lg font-extrabold [overflow-wrap:anywhere]">{{ $thread->title }}</{{ $embedded ? 'h2' : 'h1' }}>
                        @if ($thread->description)
                            <p class="whitespace-pre-line text-sm font-medium [overflow-wrap:anywhere]">{{ $thread->description }}</p>
                        @endif
                    </div>
                </div>
                <x-portal.community-attachments :attachments="$material" />
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-sm font-medium">
                        <x-portal.icon name="calendar" class="size-4 text-innov-purple" />
                        {{ collect([ForumListing::audienceLabel($thread), $thread->closes_on ? ($closed ? 'Cerró: ' : 'Cierra: ').$thread->closes_on->locale('es')->translatedFormat('j \d\e F') : null])->filter()->join(' · ') }}
                    </span>
                    @can('update', $thread)
                        <div class="flex flex-wrap gap-2">
                            <x-portal.button variant="secondary" wire:click="$set('editing', true)" class="max-sm:min-h-11">Editar</x-portal.button>
                            <x-portal.button variant="danger-outline" wire:click="ask('delete')" class="max-sm:min-h-11">Eliminar</x-portal.button>
                            @if ($closed)
                                <x-portal.button variant="secondary" wire:click="ask('extend')" class="max-sm:min-h-11">Ampliar fecha</x-portal.button>
                            @else
                                <x-portal.button variant="secondary" wire:click="ask('close')" class="max-sm:min-h-11">{{ $tables ? 'Cerrar mesa' : 'Cerrar foro' }}</x-portal.button>
                            @endif
                        </div>
                    @endcan
                </div>
            </header>

            <div class="flex flex-1 flex-col gap-3 p-3" aria-live="polite">
                <h2 class="text-sm font-extrabold text-innov-purple">{{ $tables ? 'Aportes de la comunidad' : 'Respuestas' }}</h2>
                @if ($hasOlder)
                    <x-portal.button variant="secondary" wire:click="showOlder" class="self-center max-sm:min-h-11">Ver anteriores</x-portal.button>
                @endif
                @forelse ($posts as $post)
                    <div class="flex flex-col gap-2" wire:key="post-{{ $post->id }}">
                        <x-portal.reply :item="$post" likes :can-like="! $closed" :can-reply="$canPost" :can-hide="$canModerate" :show-cycle="$showCycle" :photos="$post->photos" :attachments="$post->attachments" />
                        @foreach ($post->replies as $reply)
                            <x-portal.reply :item="$reply" :root="$post->id" likes :can-like="! $closed" :can-reply="$canPost" :can-hide="$canModerate" :show-cycle="$showCycle" :photos="$reply->photos" :attachments="$reply->attachments" class="ml-10" wire:key="post-{{ $reply->id }}" />
                        @endforeach
                        @if ($replyingTo === $post->id)
                            <form wire:submit="sendReply" class="ml-10 flex flex-col gap-2">
                                <label class="sr-only" for="respuesta-{{ $post->id }}">Tu respuesta</label>
                                <textarea id="respuesta-{{ $post->id }}" wire:model="replyContent" rows="2" maxlength="2000" class="w-full rounded-[10px] border border-innov-muted px-3 py-2 text-sm font-medium"></textarea>
                                @error('replyContent') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
                                @error('parent_post_id') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
                                <div class="flex justify-end gap-2">
                                    <x-portal.button variant="secondary" wire:click="cancelReply" class="max-sm:min-h-11">Cancelar</x-portal.button>
                                    <x-portal.button type="submit" class="max-sm:min-h-11">Responder</x-portal.button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <x-portal.empty-state>{{ $tables ? 'Todavía no hay aportes.' : 'Todavía no hay respuestas.' }}</x-portal.empty-state>
                @endforelse
                @error('parent_post_id') @if ($replyingTo === null) <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @endif @enderror
            </div>

            @if ($canPost)
                <x-portal.reply-box :placeholder="$tables ? 'Escribe tu aporte' : 'Escribe una respuesta'" :submit="$tables ? 'Enviar' : 'Responder'" :uploads="$uploads" :show-link="$showLink" />
            @elseif ($closed)
                <p class="border-t border-innov-line bg-innov-purple-soft p-4 text-center text-sm font-extrabold">{{ $tables ? 'Esta mesa ya cerró. Puedes leer los aportes.' : 'Este foro ya cerró. Puedes leer las respuestas.' }}</p>
            @endif
        </section>
    </div>

    @if ($editing)
        <livewire:community.forum-thread-form :thread-uuid="$thread->uuid" :key="'editar-'.$thread->uuid" />
    @elseif ($confirming === 'close')
        <x-portal.confirm :title="$tables ? '¿Cerrar esta mesa?' : '¿Cerrar este foro?'" icon="alert" :subject="$thread->title" :kind="$info['label']" :danger="false"
            message="Ya nadie podrá responder, pero todos podrán leer lo que se escribió. Puedes ampliar la fecha si lo necesitas." confirm="closeThread" cancel="cancelAsk" :confirm-label="$tables ? 'Sí, cerrar mesa' : 'Sí, cerrar foro'" />
    @elseif ($confirming === 'delete')
        <x-portal.confirm :title="$tables ? '¿Eliminar esta mesa?' : '¿Eliminar este foro?'" :subject="$thread->title" :kind="$info['label']"
            :message="$tables ? 'La mesa y sus aportes dejarán de verse.' : 'El foro y sus respuestas dejarán de verse.'" confirm="deleteThread" cancel="cancelAsk" confirm-label="Sí, eliminar" />
    @elseif ($confirming === 'extend')
        <x-portal.modal title="Ampliar fecha" icon="calendar" close="$wire.cancelAsk()">
            <label for="nueva-fecha" class="text-base font-extrabold">Pueden participar hasta</label>
            <input id="nueva-fecha" type="date" wire:model="newDate" min="{{ $today }}" class="min-h-11 rounded-[10px] border border-innov-muted px-3">
            @error('newDate') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
            @error('closes_on') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" wire:click="cancelAsk" class="max-sm:min-h-11">Cancelar</x-portal.button>
                <x-portal.button size="md" wire:click="extend" class="max-sm:min-h-11">Ampliar</x-portal.button>
            </div>
        </x-portal.modal>
    @elseif ($hiding)
        <x-portal.confirm :title="$tables ? '¿Eliminar este aporte?' : '¿Eliminar esta respuesta?'" :subject="$hiding->user->name" :kind="\Illuminate\Support\Str::limit($hiding->content, 120)"
            :message="($tables ? 'El aporte' : 'La respuesta').' dejará de aparecer.'" confirm="hidePost" cancel="cancelAsk" confirm-label="Sí, eliminar" />
    @endif
</div>
