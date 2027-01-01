{{--
    Ciclos y grados: marcar un ciclo marca todos sus grados. El componente Livewire
    padre declara la propiedad $model (ids como texto) y el método toggleCycle($id).
--}}
@props(['cycles', 'selected', 'model' => 'gradeIds'])
@php
    $pill = 'group inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-[40px] border border-innov-muted px-3.5 py-1.5 text-base font-medium has-checked:border-innov-purple has-checked:bg-innov-lilac has-checked:text-innov-purple has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-innov-purple sm:min-h-0';
@endphp
<div {{ $attributes->class('flex flex-col gap-2') }}>
    @foreach ($cycles as $cycle)
        @php $cycleIds = $cycle->schoolGrades->pluck('id')->map(fn ($id) => (string) $id)->all(); @endphp
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ $cycle->name }}" wire:key="ciclo-{{ $cycle->id }}">
            <button type="button" wire:click="toggleCycle({{ $cycle->id }})" aria-pressed="{{ array_diff($cycleIds, $selected) === [] ? 'true' : 'false' }}"
                class="min-h-11 w-full cursor-pointer rounded-[40px] border border-innov-muted px-3.5 py-1.5 text-left text-base font-extrabold aria-pressed:border-innov-purple aria-pressed:bg-innov-lilac aria-pressed:text-innov-purple sm:min-h-0 sm:w-36 sm:text-center">{{ $cycle->name }}</button>
            @foreach ($cycle->schoolGrades as $grade)
                <label class="{{ $pill }}" wire:key="grado-{{ $grade->id }}">
                    <input type="checkbox" value="{{ $grade->id }}" wire:model.live="{{ $model }}" class="sr-only"> {{ $grade->name }}
                </label>
            @endforeach
        </div>
    @endforeach
</div>
