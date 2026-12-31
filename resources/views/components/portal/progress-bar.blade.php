@props(['percent', 'label' => 'Avance'])
<div {{ $attributes->class('flex items-center gap-2.5') }}>
    <div class="h-3 min-w-0 flex-1 overflow-hidden rounded-xl bg-innov-line" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
        <div class="h-3 rounded-xl bg-innov-green" style="width: {{ $percent }}%"></div>
    </div>
    <span class="text-sm font-extrabold whitespace-nowrap">{{ $percent }} %</span>
</div>
