@props(['type', 'icon' => false])
@php
    $info = \App\Modules\Project\Support\ProjectTypes::ALL[$type] ?? null;
    $tones = ['purple' => 'bg-innov-lilac text-innov-purple', 'orange' => 'bg-innov-orange-soft text-innov-ink', 'blue' => 'bg-innov-blue-soft text-innov-ink'];
@endphp
@if ($info)
    <span {{ $attributes->class(['inline-flex w-fit max-w-full items-center gap-1.5 rounded-[20px] px-3 py-0.5 text-sm font-extrabold', $tones[$info['tone']]]) }}>
        @if ($icon)
            <x-portal.icon :name="$info['icon']" class="size-3.5" />
        @endif
        {{ $info['name'] }}
    </span>
@endif
