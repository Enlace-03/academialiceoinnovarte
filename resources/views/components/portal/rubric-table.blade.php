{{--
    Criterios y niveles. Desde lg es una tabla; en pantallas angostas, una tarjeta
    por criterio con los niveles apilados.
    mode 'read'   : $criteria son modelos RubricCriterion.
    mode 'choose' : además radios; $chosen = [criterion_id => level_key] y cada
                    radio usa wire:model.live "levels.{id}".
--}}
@props(['criteria', 'mode' => 'read', 'chosen' => []])
@php
    $looks = \App\Modules\Assessment\Support\LevelLook::ALL;
    $grid = 'lg:grid lg:grid-cols-[minmax(0,1.4fr)_repeat(4,minmax(0,1fr))] lg:gap-3';
@endphp
<div {{ $attributes->class('min-w-0 overflow-hidden rounded-[10px] border border-innov-ink bg-white') }}>
    <div class="hidden bg-innov-lilac px-4 py-3 {{ $grid }}" aria-hidden="true">
        <span class="self-center text-sm font-extrabold text-innov-purple">Criterios de evaluación</span>
        @foreach ($looks as $look)
            <span class="flex items-center gap-1.5 text-sm font-extrabold {{ $look['head'] }}">
                <x-portal.icon :name="$look['icon']" class="size-4 {{ $look['tint'] }}" /> {{ $look['label'] }}
            </span>
        @endforeach
    </div>

    <div class="divide-y divide-innov-line">
        @foreach ($criteria as $criterion)
            <div wire:key="criterio-{{ $criterion->id }}" class="flex flex-col gap-2 p-4 {{ $grid }}"
                @if ($mode === 'choose') role="radiogroup" aria-label="{{ $criterion->name }}" @endif>
                <h3 class="text-sm font-extrabold break-words">{{ $criterion->name }}</h3>
                @foreach ($looks as $key => $look)
                    @if ($mode === 'choose')
                        <label class="relative flex min-h-11 cursor-pointer flex-col gap-1 rounded-[10px] border-2 border-transparent p-2.5 text-sm font-medium {{ $look['soft'] }} has-checked:border-innov-ink has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-innov-purple">
                            <input type="radio" name="criterio-{{ $criterion->id }}" value="{{ $key }}" wire:model.live="levels.{{ $criterion->id }}" class="peer sr-only">
                            <span class="font-extrabold lg:sr-only">{{ $look['label'] }}</span>
                            <span class="break-words">{{ $criterion->level_descriptions[$key] ?? '—' }}</span>
                            <span class="hidden items-center gap-1 text-xs font-extrabold peer-checked:flex"><x-portal.icon name="check" class="size-3" /> Elegido</span>
                        </label>
                    @else
                        <div class="flex flex-col gap-1 rounded-[10px] p-2.5 text-sm font-medium {{ $look['soft'] }}">
                            <span class="font-extrabold lg:sr-only">{{ $look['label'] }}</span>
                            <span class="break-words">{{ $criterion->level_descriptions[$key] ?? '—' }}</span>
                        </div>
                    @endif
                @endforeach
            </div>
        @endforeach
    </div>
</div>
