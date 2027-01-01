@props(['href' => null, 'variant' => 'primary', 'size' => 'sm', 'navigate' => true, 'type' => 'button'])
@php
    $classes = 'inline-flex w-fit cursor-pointer items-center justify-center rounded-[40px] text-center font-extrabold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-purple disabled:opacity-60 '
        .($size === 'sm' ? 'px-3.5 py-1.5 text-xs ' : 'px-5 py-2 text-base ')
        .match ($variant) {
            'primary' => 'bg-innov-title text-white hover:bg-innov-purple',
            'danger' => 'bg-innov-red text-white hover:opacity-90',
            'danger-outline' => 'border border-innov-red text-innov-red hover:bg-innov-red-soft',
            default => 'border border-innov-title text-innov-title hover:bg-innov-bg',
        };
@endphp
@if ($href)
    <a href="{{ $href }}" @if ($navigate) wire:navigate @endif {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
