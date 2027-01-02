{{--
    Una respuesta. $author es un User con roles cargados. Los botones llaman a
    toggleLike, startReply y askHide del componente Livewire.
--}}
@props(['item', 'root' => null, 'likes' => false, 'canLike' => false, 'canReply' => false, 'canHide' => false, 'showCycle' => false, 'photos' => [], 'attachments' => []])
@php
    $author = $item->user;
    $staff = $author->isStaff();
    $family = $author->hasRole('parent');
    $role = $staff ? ($author->hasRole('teacher') ? 'Docente' : 'Directivo') : ($family ? 'Acudiente' : null);
    $cycle = $showCycle && ! $staff && ! $family ? $author->schoolGrade?->cycle?->name : null;
@endphp
<div {{ $attributes->class('flex gap-3') }}>
    {{-- De un acudiente solo se muestran las iniciales. --}}
    @if (! $family && auth()->user()->can('viewProfilePhoto', $author))
        <x-portal.avatar :user="$author" class="size-10 text-base" />
    @else
        <span aria-hidden="true" class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-innov-green font-extrabold text-white">{{ mb_strtoupper(mb_substr($author->name, 0, 1)) }}</span>
    @endif
    <div class="min-w-0 flex-1 rounded-[10px] px-4 py-2.5 {{ $staff ? 'bg-innov-lilac' : 'bg-innov-purple-soft' }}">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
            <p class="text-sm font-extrabold [overflow-wrap:anywhere]">{{ $author->name }}@if ($role) · {{ $role }}@elseif ($cycle) · Ciclo {{ $cycle }}@endif</p>
            <time class="text-xs text-innov-muted" datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->locale('es')->diffForHumans() }}</time>
        </div>
        @if ($item->content !== null && $item->content !== '')
            <p class="whitespace-pre-line text-sm font-medium [overflow-wrap:anywhere]">{{ $item->content }}</p>
        @endif
        <x-portal.community-attachments :attachments="$attachments" :photos="$photos" class="mt-1.5" />
        <div class="mt-1.5 flex flex-wrap items-center gap-4 text-xs font-extrabold text-innov-title">
            @if ($likes)
                @if ($canLike)
                    <button type="button" wire:click="toggleLike({{ $item->id }})" aria-pressed="{{ $item->liked ? 'true' : 'false' }}"
                        aria-label="Me gusta ({{ $item->likes_count }})" class="cursor-pointer max-sm:min-h-11 aria-pressed:text-innov-red">{{ $item->liked ? '♥' : '♡' }} {{ $item->likes_count }}</button>
                @else
                    <span aria-label="{{ $item->likes_count }} me gusta">♡ {{ $item->likes_count }}</span>
                @endif
            @endif
            @if ($canReply)
                <button type="button" wire:click="startReply({{ $root ?? $item->id }})" class="flex cursor-pointer items-center gap-1 max-sm:min-h-11"><x-portal.icon name="chat" class="size-3.5" /> Responder</button>
            @endif
            @if ($canHide)
                <button type="button" wire:click="askHide({{ $item->id }})" class="flex cursor-pointer items-center gap-1 text-innov-red max-sm:min-h-11"><x-portal.icon name="trash" class="size-3.5" /> Eliminar</button>
            @endif
        </div>
    </div>
</div>
