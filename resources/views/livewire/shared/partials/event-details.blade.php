{{-- Ventana "Ver evento" de todos los roles. $event, $type; opcionales $canEdit, $canDelete, $rescheduled. --}}
@php
    $youtube = $event->link_url && \App\Modules\Shared\Support\YoutubeUrlDetector::detect($event->link_url)['isYoutube'];
    $start = $event->start_date->copy()->locale('es');
    $end = $event->end_date->copy()->locale('es');
    $date = $event->isMultiDay()
        ? 'Del '.$event->dateLabel().($start->year === $end->year ? ' de '.$end->year : '')
        : \Illuminate\Support\Str::ucfirst($start->translatedFormat('l j \d\e F \d\e Y'));
    $rows = array_filter([
        ['icon' => 'calendar', 'label' => 'Fecha', 'value' => $date],
        ['icon' => 'clock', 'label' => 'Hora', 'value' => $event->timeLabel()],
        $event->place ? ['icon' => 'location', 'label' => 'Lugar o enlace', 'value' => $event->place, 'href' => $event->placeIsUrl() ? $event->place : null, 'wide' => true] : null,
        $event->link_url && ! $youtube ? ['icon' => 'link', 'label' => 'Link', 'value' => $event->link_url, 'href' => $event->link_url, 'wide' => true] : null,
        $event->file_type === 'document' ? ['icon' => 'doc', 'label' => 'Archivo', 'value' => $event->original_filename, 'file' => route('events.file', $event), 'wide' => true] : null,
        ['icon' => 'user', 'label' => 'Participan', 'value' => $event->participantsLabel(), 'wide' => true],
    ]);
@endphp
<x-portal.modal :title="$event->title" icon="calendar" close="$wire.closeEvent()" max-width="max-w-[620px]" wire:key="ver-{{ $event->uuid }}">
    @if ($rescheduled ?? false)
        <p class="rounded-[10px] border border-innov-green bg-innov-green-pale px-4 py-2 text-base font-medium" role="status">Enviamos un aviso a quienes participan.</p>
    @endif

    <div class="flex flex-wrap gap-2 [&>span]:text-base">
        <x-portal.status-chip :tone="$type['tone']">{{ $type['label'] }}</x-portal.status-chip>
        <x-portal.status-chip :tone="$event->hasEnded() ? 'gray' : 'orange'">{{ $event->countdownLabel() }}</x-portal.status-chip>
    </div>

    @if ($event->file_type === 'photo')
        <img src="{{ route('events.file', $event) }}" alt="{{ $event->title }}" class="h-[220px] w-full shrink-0 rounded-[10px] bg-innov-lilac object-contain">
    @endif
    @if ($youtube)
        <x-youtube-embed :url="$event->link_url" class="shrink-0" />
    @endif

    <dl class="grid gap-3 sm:grid-cols-2">
        @foreach ($rows as $row)
            <div @class(['flex min-w-0 items-start gap-3', 'sm:col-span-2' => $row['wide'] ?? false])>
                <x-portal.icon :name="$row['icon']" class="size-6 text-innov-purple" />
                <div class="min-w-0">
                    <dt class="text-base font-extrabold">{{ $row['label'] }}</dt>
                    <dd class="text-base font-medium break-words">
                        @if ($row['file'] ?? null)
                            <a href="{{ $row['file'] }}" class="text-innov-purple underline">{{ $row['value'] }}</a>
                        @elseif ($row['href'] ?? null)
                            <a href="{{ $row['href'] }}" target="_blank" rel="noopener noreferrer" class="text-innov-purple underline">{{ $row['value'] }}</a>
                        @else
                            {{ $row['value'] }}
                        @endif
                    </dd>
                </div>
            </div>
        @endforeach
    </dl>

    @if ($event->description)
        <p class="text-base font-medium break-words whitespace-pre-line">{{ $event->description }}</p>
    @endif

    <div class="flex flex-wrap justify-end gap-3">
        @php $meetingPost = $event->staffPost()->first(); @endphp
        @if ($meetingPost && auth()->user()->can('view', $meetingPost))
            <x-portal.button variant="secondary" size="md" :href="route('portal.staff-posts.show', $meetingPost)" class="max-sm:min-h-11">Ver la reunión</x-portal.button>
        @endif
        @if ($canDelete ?? false)
            <x-portal.button variant="danger-outline" size="md" wire:click="askDelete" class="max-sm:min-h-11 sm:mr-auto">
                <x-portal.icon name="trash" class="mr-2 size-4" /> Eliminar evento
            </x-portal.button>
        @endif
        @if ($canEdit ?? false)
            <x-portal.button variant="secondary" size="md" wire:click="editEvent('{{ $event->uuid }}')" class="max-sm:min-h-11">
                <x-portal.icon name="pencil" class="mr-2 size-4" /> Editar
            </x-portal.button>
        @endif
        <x-portal.button size="md" wire:click="closeEvent" class="max-sm:min-h-11">Listo</x-portal.button>
    </div>
</x-portal.modal>
