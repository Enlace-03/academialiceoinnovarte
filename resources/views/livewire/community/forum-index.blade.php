@php
    use App\Modules\Community\Support\ForumKinds;
    use App\Modules\Community\Support\ForumListing;
@endphp
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-extrabold">Foros</h1>
        @if ($canCreate)
            <x-portal.button size="md" wire:click="$set('creating', true)" class="!py-[5px] max-sm:min-h-11">
                <x-portal.icon name="plus" class="mr-2 size-4" /> Crear foro
            </x-portal.button>
        @endif
    </div>

    @if ($managesPosts)
        <livewire:community.staff-post-form :key="'publicar'" />
    @endif

    @if ($filters !== [])
        <x-portal.filter-pills :filters="$filters" :current="$current" />
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($threads as $thread)
            @php
                $info = ForumKinds::describe($thread->kind, $thread->category);
                $cover = $thread->attachments->firstWhere('type', 'cover');
                $closed = $thread->isClosed();
                $url = route($thread->isTable() ? 'portal.tables.show' : 'portal.forums.show', [$thread, 'ver' => $current]);
                $when = $thread->closes_on
                    ? ($closed ? 'Cerró: ' : 'Cierra: ').$thread->closes_on->locale('es')->translatedFormat('j \d\e F')
                    : null;
                $lead = $isStudent ? $thread->creator?->name : ForumListing::audienceLabel($thread);
            @endphp
            <x-portal.thread-card wire:key="hilo-{{ $thread->uuid }}" :tone="$info['tone']" :icon="$info['icon']" :label="$info['label']"
                :title="$thread->title" :description="$thread->description" :url="$url" :cover="$cover ? route('community.attachments.show', $cover) : null"
                :meta="collect([$lead, $when])->filter()->join(' · ')" :state="$thread->closingState()"
                :count="$thread->posts_count.' '.($thread->posts_count === 1 ? 'respuesta' : 'respuestas')"
                :action="$closed ? 'Ver foro' : ($isStudent ? 'Participar' : 'Abrir')">
                @can('delete', $thread)
                    <x-portal.delete-button :label="'Eliminar '.$thread->title" wire:click="askDelete('{{ $thread->uuid }}')" />
                @endcan
            </x-portal.thread-card>
        @endforeach
    </div>

    @if ($posts->isNotEmpty())
        @include('livewire.community.partials.staff-post-cards')
    @endif

    @if ($threads->isEmpty() && $posts->isEmpty())
        <x-portal.empty-state>No hay nada para mostrar.</x-portal.empty-state>
    @elseif ($total > $threads->count() + $posts->count())
        <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
    @endif

    @if ($creating)
        <livewire:community.forum-thread-form :key="'nuevo-foro'" />
    @endif

    @if ($deletingPost)
        <x-portal.confirm title="¿Eliminar esta publicación?" :subject="$deletingPost->title" :kind="\App\Modules\Community\Support\StaffPostTypes::ALL[$deletingPost->type]['label']"
            message="Dejará de verse para quienes la reciben, junto con sus respuestas." confirm="deletePost" cancel="cancelDelete" confirm-label="Sí, eliminar" />
    @endif

    @if ($deleting)
        <x-portal.confirm title="¿Eliminar este foro?" :subject="$deleting->title" :kind="ForumKinds::describe($deleting->kind, $deleting->category)['label']"
            message="El foro y sus respuestas dejarán de verse." confirm="delete" cancel="cancelDelete" confirm-label="Sí, eliminar" />
    @endif
</div>
