@props(['comments'])
<section {{ $attributes->class('flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-5') }}>
    <h2 class="text-xl font-extrabold text-innov-purple">Comentarios del docente</h2>
    @forelse ($comments as $comment)
        <div class="flex flex-col gap-1 rounded-[10px] bg-innov-bg px-4 py-3">
            <p class="line-clamp-2 text-sm font-extrabold">{{ $comment['activity']->description }}</p>
            @if ($comment['evaluation']->feedback)
                <p class="text-base font-medium break-words">{{ $comment['evaluation']->feedback }}</p>
            @endif
            <x-evaluation-feedback-document :attachment="$comment['evaluation']->attachment" />
            @if ($comment['evaluation']->evaluated_at)
                <p class="text-sm font-medium text-innov-muted">{{ $comment['evaluation']->evaluated_at->locale('es')->translatedFormat('j \d\e F') }}</p>
            @endif
        </div>
    @empty
        <x-portal.empty-state>Aquí verás los comentarios del docente.</x-portal.empty-state>
    @endforelse
</section>
