{{-- Fila de tarea del calendario. $entry trae 'kind'; $showDate la fecha. --}}
@php
    [$dot, $tone] = [
        'overdue' => ['bg-innov-red', 'red'],
        'immediate' => ['bg-innov-orange', 'orange'],
        'upcoming' => ['bg-innov-amber', 'yellow'],
        'delivered' => ['bg-innov-green', 'green'],
    ][$entry['kind']];
    $submit = in_array($entry['kind'], ['overdue', 'immediate'], true);
    $url = route('student.evidence.show', ['project' => $entry['project'], 'evidence' => $entry['evidence']]).'#tu-entrega';
@endphp
<div wire:key="tarea-{{ $showDate ? 'mes' : 'dia' }}-{{ $entry['evidence']->id }}" class="flex flex-col gap-2.5 rounded-[10px] border border-innov-line bg-white px-4 py-3 sm:flex-row sm:items-center sm:gap-4">
    <div class="flex items-center gap-3">
        <span class="size-4 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
        @if ($showDate)
            <span class="text-lg font-extrabold text-innov-purple sm:w-28">{{ $entry['due_date']->locale('es')->translatedFormat('j \d\e M') }}</span>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <p class="line-clamp-2 text-lg font-extrabold">{{ $entry['evidence']->description }}</p>
        <p class="text-base font-medium">{{ collect([$entry['project']->title, $entry['project']->createdBy?->name])->filter()->join(' · ') }}</p>
    </div>
    <x-portal.status-chip :tone="$tone">{{ \App\Livewire\Student\MyCalendar::KINDS[$entry['kind']]['title'] }}</x-portal.status-chip>
    <x-portal.button :href="$url" size="md" :variant="$submit ? 'primary' : 'secondary'" class="max-sm:min-h-11 max-sm:w-full">{{ $submit ? 'Entregar' : 'Ver tarea' }}</x-portal.button>
</div>
