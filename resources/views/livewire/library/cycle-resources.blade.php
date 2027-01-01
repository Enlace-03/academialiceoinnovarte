@php
    $manages = auth()->user()->checkPermissionTo('library.official.manage');
    $colors = [1 => 'bg-innov-blue-soft', 2 => 'bg-innov-orange-soft', 3 => 'bg-innov-green-soft', 4 => 'bg-innov-teal-soft'];
    $intro = [
        'abp' => 'Aprendizaje Basado en Proyectos. Cada ciclo tiene tres proyectos en PDF.',
        'taller' => 'Talleres para disfrutar el tiempo libre. Cada ciclo tiene dos talleres en PDF.',
        'catedra' => 'Espacio para la formación en valores, la convivencia, el cuidado de sí, de los demás y del entorno.',
    ][$section];
    $image = ['abp' => 'abp', 'taller' => 'taller', 'catedra' => 'catedra'][$section];
    $topics = array_values(config('library.topics'));
@endphp
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-portal.breadcrumb :items="['Recursos pedagógicos' => route('portal.library')]" :current="$heading" />
        @if ($projectLinks !== [])
            <div class="flex flex-wrap gap-3">
                @foreach ($projectLinks as $label => $url)
                    <x-portal.button :href="$url" :navigate="false" size="md" class="max-sm:min-h-11">{{ $label }}</x-portal.button>
                @endforeach
            </div>
        @endif
    </div>
    <p class="text-base font-medium">{{ $intro }}</p>
    @include('livewire.library.notice')

    @foreach ($cycles as ['cycle' => $cycle, 'buttons' => $buttons])
        @php $visible = array_filter($buttons, fn ($b) => $manages || $b['item']); @endphp
        <article class="flex flex-col gap-5 rounded-[10px] border border-innov-ink p-5 md:min-h-[188px] md:flex-row md:items-center {{ $colors[$cycle->order] ?? 'bg-white' }}" wire:key="c-{{ $cycle->id }}">
            <img src="{{ asset("images/innovartec/recursos/{$image}-{$cycle->order}.webp") }}" alt="" width="240" height="150" class="h-auto w-full max-w-[240px] shrink-0 self-center rounded-[10px]">
            <div class="flex min-w-0 flex-1 flex-col items-start gap-1">
                <span class="rounded-[20px] bg-white px-3 py-0.5 text-sm font-extrabold">{{ $section === 'catedra' ? 'Ciclo '.$cycle->name : 'Ciclo '.$cycle->order }}</span>
                <h2 class="text-2xl font-extrabold break-words">{{ $section === 'catedra' ? 'Módulo '.$cycle->order : 'Ciclo '.$cycle->name }}</h2>
                <p class="text-base font-medium">Grados {{ $cycle->schoolGrades->pluck('level')->join(', ') }}</p>
                @if ($section === 'catedra' && isset($topics[$cycle->order - 1]))
                    <p class="text-base font-medium">{{ $topics[$cycle->order - 1]['name'] }}</p>
                @endif
            </div>
            <div class="grid shrink-0 gap-3 sm:grid-cols-2">
                @forelse ($visible as $n => $button)
                    @php $name = ['abp' => "ABP {$n}", 'taller' => "taller {$n}", 'catedra' => "Módulo {$n}"][$section]; @endphp
                    @if ($button['item'])
                        <x-portal.button :href="route('portal.library.show', $button['item']->uuid)" variant="secondary" size="md" class="w-full gap-2 bg-white max-sm:min-h-11">
                            <x-portal.icon name="doc" class="size-4" /> {{ $section === 'catedra' ? $name : 'Ver '.$name }}
                        </x-portal.button>
                    @else
                        <x-portal.button variant="secondary" size="md" wire:click="uploadOfficial('{{ $button['slot'] }}')" class="w-full border-dashed max-sm:min-h-11">Subir {{ $name }}</x-portal.button>
                    @endif
                @empty
                    <p class="text-base font-medium sm:col-span-2">Todavía no hay PDF</p>
                @endforelse
            </div>
        </article>
    @endforeach

    @if ($more->isNotEmpty())
        <h2 class="text-xl font-extrabold text-innov-title">Más recursos</h2>
        @foreach ($more as $item)
            <x-portal.library-row :item="$item" :viewer="auth()->user()" wire:key="m-{{ $item->id }}" />
        @endforeach
    @endif

    @include('livewire.library.partials-windows')
</div>
