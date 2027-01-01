<div>
    <a href="{{ route('portal.home') }}" wire:navigate class="text-sm text-innov-purple hover:underline">
        &larr; Inicio
    </a>

    <h1 class="text-xl font-extrabold mt-2">Campos de pensamiento de {{ $child->name }}</h1>

    @if ($fields->isEmpty())
        <p class="text-sm text-gray-500 mt-4">
            Todavía no hay avance registrado en ningún campo de pensamiento para {{ $child->name }}.
        </p>
    @else
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($fields as $entry)
                <a href="{{ route('parent.child.field.projects', ['child' => $child, 'field' => $entry['thinkingField']]) }}"
                   wire:navigate
                   class="block rounded-[10px] border border-innov-ink bg-white p-4 hover:bg-innov-bg">
                    <div class="mb-1 text-sm font-medium">{{ $entry['thinkingField']->name }}</div>
                    <x-portal.project-progress :student="$child" :percent="$entry['progressPct']" />
                </a>
            @endforeach
        </div>
    @endif
</div>
