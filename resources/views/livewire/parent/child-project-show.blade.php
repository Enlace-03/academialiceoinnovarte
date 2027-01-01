@php $date = fn ($value) => $value->locale('es')->translatedFormat('j \d\e F'); @endphp

<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="['Proyectos' => route('parent.projects.index', ['hijo' => $child->uuid])]" :current="$project->title" />

    <section class="flex flex-col gap-6 rounded-[10px] border border-innov-ink bg-white p-5 md:flex-row">
        <x-portal.project-cover :project="$project"
            class="h-40 w-full rounded-[10px] md:h-[180px] md:w-[300px]" />
        <div class="flex min-w-0 flex-1 flex-col items-start gap-2">
            <x-portal.status-chip :tone="$summary->finished ? 'green' : 'yellow'">{{ $summary->finished ? 'Terminado' : 'En desarrollo' }}</x-portal.status-chip>
            <h1 class="text-2xl font-extrabold break-words">{{ $project->title }}</h1>
            <p class="text-base font-medium">{{ $project->purpose ?: $project->guiding_question }}</p>
            <p class="text-base font-medium">{{ collect([
                $project->createdBy ? 'Docente: '.$project->createdBy->name : null,
                ($closing = $project->closes_on ?? $summary->closingDate) ? 'Fecha de cierre: '.$date($closing) : null,
            ])->filter()->join(' · ') }}</p>
            <div class="flex w-full flex-wrap items-center gap-3">
                <x-portal.project-progress :student="$child" :percent="$progressSummary['pct']" class="w-full sm:w-[340px]" />
                @if ($progressSummary['level'])
                    <x-portal.level-chip :level="$progressSummary['level']" />
                @endif
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-5">
        <h2 class="text-xl font-extrabold text-innov-purple">Actividades y fechas de entrega</h2>

        @if ($activities->isEmpty())
            <x-portal.empty-state>El docente todavía no ha puesto actividades.</x-portal.empty-state>
        @endif

        @foreach ($phases as $phase)
            <div id="fase-{{ $phase->id }}" class="flex scroll-mt-4 flex-col gap-2">
                @if ($project->structure !== 'libre')
                    <h3 class="text-sm font-extrabold text-innov-muted">{{ $phase->name }}</h3>
                @endif
                @foreach ($activities->get($phase->id, []) as $activity)
                    @php $level = $activity['state'] === 'graded' ? $activity['submission']->evaluations->first()?->consolidatedLevel() : null; @endphp
                    <a href="{{ route('parent.child.evidence.show', ['child' => $child, 'project' => $project, 'evidence' => $activity['evidence']]) }}" wire:navigate
                        wire:key="actividad-{{ $activity['evidence']->id }}"
                        class="flex flex-col gap-2 rounded-[10px] border border-innov-line px-4 py-3 hover:bg-innov-bg sm:flex-row sm:items-center sm:justify-between">
                        <span class="min-w-0">
                            <span class="line-clamp-2 text-lg font-extrabold">{{ $activity['evidence']->description }}</span>
                            <span class="block text-base font-medium">{{ $activity['due_date'] ? 'Fecha de entrega: '.$date($activity['due_date']) : 'Sin fecha de entrega' }}</span>
                        </span>
                        <span class="flex flex-wrap items-center gap-2">
                            <x-portal.status-chip :tone="$activity['tone']">{{ $activity['label'] }}</x-portal.status-chip>
                            @if ($level)
                                <x-portal.level-chip :level="$level" />
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </section>

    <x-portal.teacher-comments :comments="$comments" />

    @if ($resourceCards->isNotEmpty())
        <section class="flex flex-col gap-3.5">
            <h2 class="text-xl font-extrabold text-innov-purple">Recursos</h2>
            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($resourceCards as $card)
                    <x-portal.resource-card wire:key="{{ $card['key'] }}" :type="$card['type']" :name="$card['name']" :meta="$card['meta']" :url="$card['url']" :text="$card['text']" :file="$card['file']" :kind="$card['kind']" />
                @endforeach
            </div>
        </section>
    @endif
</div>
