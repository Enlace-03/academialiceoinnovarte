@php
    $styles = [
        'orange' => ['bg-innov-orange-soft', 'text-innov-orange-strong', 'bg-innov-orange text-innov-ink'],
        'green' => ['bg-innov-green-soft', 'text-innov-green-ink', 'bg-innov-green text-innov-ink'],
        'blue' => ['bg-innov-blue-soft', 'text-innov-blue-ink', 'bg-innov-blue-ink text-white'],
        'teal' => ['bg-innov-teal-soft', 'text-innov-teal-ink', 'bg-innov-teal text-innov-ink'],
    ];
    $cycleOptions = ['' => 'Todos'] + $cycles->mapWithKeys(fn ($c) => [$c->order => $c->name.' · Grados '.$c->schoolGrades->pluck('level')->join(', ')])->all();
    $topicOptions = ['' => 'Todos'] + array_map(fn ($t) => $t['name'], $topics);
    $yearOptions = ['' => 'Todos'] + $years->mapWithKeys(fn ($y) => [$y => (string) $y])->all();
@endphp
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-extrabold text-innov-title">Metas de aprendizaje</h1>
        @if (auth()->user()->checkPermissionTo('library.official.manage'))
            <x-portal.button size="md" wire:click="openGoal" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Subir PDF</x-portal.button>
        @endif
    </div>
    @include('livewire.library.notice')
    <x-portal.search-input label="Buscar metas" />
    <div class="grid gap-5 sm:grid-cols-3">
        <x-portal.listbox name="cycle" label="Ciclo" :value="$cycle" :options="$cycleOptions" />
        <x-portal.listbox name="topic" label="Campo de pensamiento" :value="$topic" :options="$topicOptions" />
        <x-portal.listbox name="year" label="Año lectivo" :value="$year" :options="$yearOptions" />
    </div>

    @foreach ($goals as $goal)
        @php [$bg, $title, $button] = $styles[$topics[$goal->topic]['color'] ?? 'orange']; @endphp
        <article class="flex flex-col gap-5 rounded-[10px] border border-innov-ink p-5 sm:min-h-[224px] sm:flex-row sm:items-center {{ $bg }}" wire:key="g-{{ $goal->id }}">
            <img src="{{ asset('images/innovartec/recursos/meta.webp') }}" alt="" width="240" height="182" class="h-auto w-full max-w-[240px] self-center rounded-[10px]">
            <div class="min-w-0 flex-1">
                <h2 class="text-2xl font-extrabold break-words {{ $title }}">{{ $topics[$goal->topic]['name'] ?? $goal->title }}</h2>
                <p class="text-base font-medium">{{ $goal->cycle ? 'Ciclo '.$goal->cycle->name.' · '.$goal->school_year : 'Todos los ciclos · '.$goal->school_year }}</p>
                <p class="text-base font-extrabold">Meta de aprendizaje</p>
                <p class="text-base font-medium break-words">{{ $goal->description ?: 'El documento completo está en PDF.' }}</p>
            </div>
            <a href="{{ route('portal.goals.show', $goal->uuid) }}" wire:navigate aria-label="Ver más: {{ $goal->title }}" class="inline-flex min-h-11 items-center justify-center rounded-[40px] px-6 py-2 text-base font-extrabold {{ $button }}">Ver más</a>
        </article>
    @endforeach

    @foreach ($empty as $key)
        @php [$bg, $title] = $styles[$topics[$key]['color']]; @endphp
        <article class="rounded-[10px] border border-innov-ink p-5 {{ $bg }}" wire:key="e-{{ $key }}">
            <h2 class="text-2xl font-extrabold {{ $title }}">{{ $topics[$key]['name'] }}</h2>
            <p class="text-base font-medium">Todavía no hay PDF</p>
        </article>
    @endforeach

    @if ($goals->isEmpty() && $empty === [])
        <x-portal.empty-state>No encontramos metas con esos filtros.</x-portal.empty-state>
    @endif

    @if ($uploading)
        <livewire:library.goal-upload-form />
    @endif
</div>
