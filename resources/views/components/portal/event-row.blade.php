{{--
    Fila de evento. $type: la entrada de SchoolEventPresentation de su tipo.
    El padre expone openEvent y, si $canEdit, editEvent.
--}}
@props(['event', 'type', 'showDate' => true, 'chip' => false, 'canEdit' => false, 'compact' => false])
@php $text = $compact ? 'text-lg' : 'text-xl'; @endphp
<div {{ $attributes->class('flex flex-col gap-2.5 rounded-[10px] border border-innov-ink bg-white px-3.5 py-2.5 sm:flex-row sm:items-center sm:gap-3.5') }}>
    <div class="flex items-center gap-3">
        <span class="size-4 shrink-0 rounded-full {{ $type['dot'] }}" aria-hidden="true"></span>
        @if ($showDate)
            <span class="{{ $text }} font-extrabold text-innov-purple {{ $compact ? 'sm:w-[120px]' : 'sm:w-[150px]' }}">{{ $event->dateLabel() }}</span>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <p class="{{ $text }} font-extrabold break-words">{{ $event->title }}</p>
        <p class="text-base font-medium break-words">{{ $event->summary() }}</p>
    </div>
    @if ($chip)
        <x-portal.status-chip :tone="$type['tone']">{{ $type['label'] }}</x-portal.status-chip>
    @endif
    <x-portal.button :size="$compact || $chip ? 'md' : 'sm'" wire:click="openEvent('{{ $event->uuid }}')" class="max-sm:min-h-11 max-sm:w-full">Ver evento</x-portal.button>
    @if ($canEdit)
        <x-portal.button variant="secondary" wire:click="editEvent('{{ $event->uuid }}')" class="max-sm:min-h-11 max-sm:w-full">Editar</x-portal.button>
    @endif
</div>
