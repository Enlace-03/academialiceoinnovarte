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
            $joins = ! $closed && $post->type === 'reunion_virtual';
            $action = match (true) {
                $closed => 'Ver foro',
                $managesPosts && $post->type === 'reunion_presencial' => 'Ver',
                $attendance !== null && $post->type === 'reunion_presencial' => 'Ver',
                default => $info['action'],
            };
        @endphp
        <x-portal.thread-card wire:key="pub-{{ $post->uuid }}" :tone="$info['tone']" :icon="$info['icon']" :label="$info['label']" :title="$post->title"
            :description="$post->message" :url="$url" :cover="$cover ? route('community.attachments.show', $cover) : null"
            :meta="$attendance === null ? $when : $when.' · '.($attendance === 'yes' ? 'Confirmaste tu asistencia' : 'No asistirás')"
            :state="$post->closingState()" :count="$post->replies_count.' '.($post->replies_count === 1 ? 'respuesta' : 'respuestas')"
            :action="$action" :external="$joins ? $post->meeting_url : null">
            @if ($managesPosts)
                <x-portal.delete-button :label="'Eliminar '.$post->title" wire:click="askDeletePost('{{ $post->uuid }}')" />
            @endif
        </x-portal.thread-card>
    @endforeach
</div>
