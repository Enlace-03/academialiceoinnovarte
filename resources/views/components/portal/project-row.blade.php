{{-- Tarjeta de proyecto, para estudiante y acudiente. El slot es el chip de estado. --}}
@props(['project', 'student', 'percent', 'href', 'action', 'meta' => null, 'question' => null, 'wide' => false])
<article {{ $attributes->class('flex flex-col gap-5 rounded-[10px] border border-innov-ink bg-white px-5 py-[18px] sm:flex-row') }}>
    <img src="{{ asset('images/innovartec/portal/proyecto-portada.webp') }}" alt=""
        @class(['h-40 w-full shrink-0 rounded-[10px] object-cover', 'sm:h-[150px] sm:w-[250px]' => $wide, 'sm:h-[175px] sm:w-[138px]' => ! $wide])>

    <div class="flex min-w-0 flex-1 flex-col gap-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-portal.status-chip tone="lilac">ABP</x-portal.status-chip>
            {{ $slot }}
        </div>
        <h2 class="text-xl font-extrabold break-words">{{ $project->title }}</h2>
        @if ($question)
            <p class="text-base font-medium">{{ $question }}</p>
        @endif
        @if ($meta)
            <p class="text-base font-medium">{{ $meta }}</p>
        @endif
        <div class="mt-auto flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-portal.project-progress :student="$student" :percent="$percent" @class(['w-full', 'sm:max-w-[360px]' => $wide, 'sm:max-w-[420px]' => ! $wide]) />
            <x-portal.button :href="$href" size="md" class="max-sm:min-h-11 max-sm:w-full">{{ $action }}</x-portal.button>
        </div>
    </div>
</article>
