<div class="grid gap-4 md:grid-cols-2">
    @foreach ($posts as $post)
        @php
            $info = \App\Modules\Community\Support\StaffPostTypes::ALL[$post->type];
            $cover = $post->attachments->firstWhere('type', 'cover');
            $closed = $post->isClosed();
            $url = route('portal.staff-posts.show', $post);
            $when = $post->isMeeting()
                ? $post->meeting_date->locale('es')->translatedFormat('j \d\e F').' · '.\Illuminate\Support\Carbon::parse($post->meeting_time)->format('g:i a').($post->place ? ' · '.$post->place : '')
                : ($post->type === 'aviso' ? 'Aviso del ' : 'Publicado el ').$post->created_at->copy()->timezone(config('innovartec.timezone'))->locale('es')->translatedFormat('j \d\e F');
            $attendance = $post->receipts->first()?->attendance;
            // El docente confirma desde la tarjeta; el enlace aparece cuando dijo que sí.
            $asks = ! $closed && $attendance === null && $post->isMeeting() && auth()->user()->can('answer', $post);
            $joins = ! $closed && $post->type === 'reunion_virtual' && ($managesPosts || $attendance === 'yes');
            $action = match (true) {
                $asks => null,
                $closed => 'Ver foro',
                $joins => 'Unirse',
                $post->isMeeting() => 'Ver',
                default => $info['action'],
            };
        @endphp
        <x-portal.thread-card wire:key="pub-{{ $post->uuid }}" :tone="$info['tone']" :icon="$info['icon']" :label="$info['label']" :title="$post->title"
            :description="$post->message" :url="$url" :cover="$cover ? route('community.attachments.show', $cover) : null"
            :meta="collect([$managesPosts ? 'Para: '.\App\Modules\Community\Support\StaffPostAudience::label($post) : null, $when, $attendance === null ? null : ($attendance === 'yes' ? 'Confirmaste tu asistencia' : 'No asistirás')])->filter()->join(' · ')"
            :state="$post->closingState()" :count="$post->replies_count.' '.($post->replies_count === 1 ? 'respuesta' : 'respuestas')"
            :action="$action" :external="$joins ? $post->meeting_url : null">
            @if ($asks)
                <x-portal.button wire:click="answer('{{ $post->uuid }}', 'yes')" class="max-sm:min-h-11">Confirmar</x-portal.button>
                <x-portal.button variant="secondary" wire:click="answer('{{ $post->uuid }}', 'no')" class="max-sm:min-h-11">No puedo</x-portal.button>
            @endif
            @if ($managesPosts)
                <x-portal.delete-button :label="'Eliminar '.$post->title" wire:click="askDeletePost('{{ $post->uuid }}')" />
            @endif
        </x-portal.thread-card>
    @endforeach
</div>
