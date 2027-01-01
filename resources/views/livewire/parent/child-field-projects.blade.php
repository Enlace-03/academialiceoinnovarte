<div>
    <a href="{{ route('parent.child.fields', $child) }}" wire:navigate class="text-sm text-innov-purple hover:underline">
        &larr; Campos de pensamiento de {{ $child->name }}
    </a>

    <h1 class="text-xl font-extrabold mt-2">{{ $field->name }}</h1>

    @if ($projects->isEmpty())
        <p class="text-sm text-gray-500 mt-4">
            Todavía no hay proyectos publicados que toquen este campo para {{ $child->name }}.
        </p>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($projects as $project)
                @php $summary = $this->progressSummary($project); @endphp
                <a href="{{ route('parent.child.project.show', ['child' => $child, 'project' => $project]) }}"
                   wire:navigate
                   class="block rounded-[10px] border border-innov-ink bg-white p-4 hover:bg-innov-bg">
                    <div class="flex items-center justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <h2 class="font-medium">{{ $project->title }}</h2>
                            <p class="text-sm text-gray-500 mt-1">{{ $project->guiding_question }}</p>
                        </div>
                        @if ($summary['level'])
                            <x-portal.level-chip :level="$summary['level']" class="whitespace-nowrap" />
                        @endif
                    </div>

                    <div class="mt-3">
                        <div class="mb-1 text-xs text-innov-muted">Avance</div>
                        <x-portal.project-progress :student="$child" :percent="$summary['pct']" />
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
