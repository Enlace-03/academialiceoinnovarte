{{-- Recuadro lila de Figma con la foto de la persona o el ícono. $src pisa la foto guardada (vista previa). --}}
@props(['user' => null, 'src' => null, 'icon' => 'user'])
@php
    $src ??= $user?->hasPhoto() ? route('profile.photo', $user).'?v='.$user->updated_at?->timestamp : null;
@endphp
<span {{ $attributes->class('inline-flex shrink-0 items-center justify-center overflow-hidden rounded-[20px] bg-innov-lilac') }}>
    @if ($src)
        <img src="{{ $src }}" alt="" class="size-full object-cover">
    @else
        <x-portal.icon :name="$icon" class="size-2/5 text-innov-title" />
    @endif
</span>
