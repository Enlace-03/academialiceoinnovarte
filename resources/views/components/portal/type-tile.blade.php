{{-- Cuadro con el ícono del tipo de proyecto (o uno genérico). --}}
@props(['type' => null])
@php
    $info = \App\Modules\Project\Support\ProjectTypes::ALL[$type] ?? ['icon' => 'file', 'tone' => 'purple'];
    $tones = ['purple' => 'bg-innov-lilac text-innov-purple', 'orange' => 'bg-innov-orange-soft text-innov-orange', 'blue' => 'bg-innov-blue-soft text-innov-blue'];
@endphp
<span {{ $attributes->class(['inline-flex size-14 shrink-0 items-center justify-center rounded-[10px]', $tones[$info['tone']]]) }}>
    <x-portal.icon :name="$info['icon']" class="size-6" />
</span>
