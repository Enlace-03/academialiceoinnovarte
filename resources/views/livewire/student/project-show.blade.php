@php
    $date = fn ($value) => $value->locale('es')->translatedFormat('j \d\e F');
    $chip = $summary->chip();
@endphp

<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="['Mis proyectos' => route('student.projects.index')]" :current="$project->title" />

    <section class="flex flex-col gap-3.5 rounded-[10px] border border-innov-ink bg-white p-5">
        <div class="flex flex-col gap-3.5 sm:flex-row sm:gap-5">
            <img src="{{ asset('images/innovartec/portal/proyecto-portada.webp') }}" alt=""
                class="h-40 w-full shrink-0 rounded-[10px] object-cover sm:h-[196px] sm:w-[170px]">

            <div class="flex min-w-0 flex-1 flex-col gap-3.5 xl:flex-row">
                <div class="flex min-w-0 flex-1 flex-col items-start gap-2">
                    <div class="flex flex-wrap gap-2">
                        <x-portal.status-chip tone="lilac">ABP</x-portal.status-chip>
                        @if ($chip)
                            <x-portal.status-chip :tone="$chip['tone']">{{ $chip['label'] }}</x-portal.status-chip>
                        @endif
                    </div>
                    <h1 class="text-2xl font-extrabold break-words">{{ $project->title }}</h1>
                    <p class="text-base font-medium">{{ $project->guiding_question }}</p>
                    @foreach ($thinkingFields as $field)
                        <x-portal.status-chip tone="blue">Campo de pensamiento: {{ $field->name }}</x-portal.status-chip>
                    @endforeach
                </div>

                <dl class="flex flex-wrap gap-5 xl:w-[210px] xl:shrink-0 xl:flex-col xl:gap-3.5">
                    <div class="flex items-center gap-2.5">
                        <x-portal.icon name="date" class="size-[22px] text-innov-purple" />
                        <div>
                            <dt class="text-sm font-medium text-innov-muted">Fecha de cierre</dt>
                            <dd class="text-base font-extrabold">{{ $summary->closingDate ? $date($summary->closingDate) : 'Sin fecha' }}</dd>
                        </div>
                    </div>
                    @if ($project->createdBy)
                        <div class="flex items-center gap-2.5">
                            <x-portal.icon name="user" class="size-[22px] text-innov-purple" />
                            <div>
                                <dt class="text-sm font-medium text-innov-muted">Docente</dt>
                                <dd class="text-base font-extrabold">{{ $project->createdBy->name }}</dd>
                            </div>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-base font-extrabold">Avance</span>
                <x-portal.project-progress :student="auth()->user()" :percent="$progressSummary['pct']" class="w-full sm:w-[330px]" />
                @if ($progressSummary['level'])
                    <x-portal.level-chip :level="$progressSummary['level']" />
                @endif
            </div>
            <div class="flex flex-col gap-2.5 sm:flex-row">
                @if ($download)
                    <x-portal.button :href="$download->url_or_path" :navigate="false" variant="secondary" size="md" class="gap-2 max-sm:min-h-11 max-sm:w-full" target="_blank" rel="noopener noreferrer">
                        <x-portal.icon name="download" class="size-4" /> Descargar actividad
                    </x-portal.button>
                @endif
                <x-portal.button href="#chat-individual" :navigate="false" size="md" class="gap-2 max-sm:min-h-11 max-sm:w-full">
                    <x-portal.icon name="chat" class="size-4" /> Chat con el docente
                </x-portal.button>
            </div>
        </div>
    </section>

    @if ($resourceCards->isNotEmpty())
        <section class="flex flex-col gap-3.5">
            <h2 class="text-xl font-extrabold text-innov-purple">Recursos que puso tu docente</h2>
            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($resourceCards as $card)
                    <x-portal.resource-card wire:key="{{ $card['key'] }}" :type="$card['type']" :name="$card['name']" :meta="$card['meta']" :url="$card['url']" :text="$card['text']" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- El HTML va en orden de móvil; en escritorio la cuadrícula pone la lista a la derecha. --}}
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_280px] lg:grid-rows-[auto_1fr] xl:grid-cols-[minmax(0,1fr)_330px]">
        <section class="flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-5 lg:col-start-2 lg:row-start-1">
            <h2 class="text-xl font-extrabold text-innov-purple">Lista de actividades</h2>

            @if ($activities->isEmpty())
                <x-portal.empty-state>Tu docente todavía no ha puesto actividades.</x-portal.empty-state>
            @endif

            @foreach ($phases as $phase)
                <div id="fase-{{ $phase->id }}" class="flex flex-col gap-2">
                    <h3 class="text-sm font-extrabold text-innov-muted">{{ $phase->name }}</h3>

                    @foreach ($activities->get($phase->id, []) as $activity)
                        @php
                            $evidence = $activity['evidence'];
                            $done = in_array($activity['state'], ['delivered', 'graded'], true);
                            [$tone, $label] = match ($activity['state']) {
                                'graded' => ['green', 'Calificada'],
                                'delivered' => ['green', 'Entregada'],
                                'returned' => ['orange', 'Devuelta'],
                                'overdue' => ['red', 'Ya venció'],
                                'immediate' => ['orange', $activity['due_date']->isToday() ? 'Vence hoy' : 'Vence mañana'],
                                'upcoming' => $evidence->id === $nextUpcomingId
                                    ? ['yellow', 'Próxima: '.$date($activity['due_date'])]
                                    : ['gray', $date($activity['due_date'])],
                                default => ['gray', 'Sin fecha'],
                            };
                            $level = $activity['state'] === 'graded' ? $activity['submission']->evaluations->first()?->consolidatedLevel() : null;
                            $current = $open && $open['evidence']->id === $evidence->id;
                        @endphp
                        <a href="{{ route('student.evidence.show', ['project' => $project, 'evidence' => $evidence]) }}#tu-entrega" wire:navigate
                            wire:key="actividad-{{ $evidence->id }}" @if ($current) aria-current="true" @endif
                            @class(['flex min-h-11 items-start gap-2.5 rounded-lg p-2 hover:bg-innov-bg', 'bg-innov-bg' => $current])>
                            <span aria-hidden="true" @class(['mt-0.5 flex size-[22px] shrink-0 items-center justify-center rounded-[5px] border', 'border-innov-green bg-innov-green' => $done, 'border-innov-muted bg-white' => ! $done])>
                                @if ($done)
                                    <x-portal.icon name="check" class="size-4 text-white" />
                                @endif
                            </span>
                            <span class="flex min-w-0 flex-col gap-1">
                                <span class="line-clamp-2 text-base font-medium">{{ $evidence->description }}</span>
                                <span class="flex flex-wrap gap-1.5">
                                    <x-portal.status-chip :tone="$tone">{{ $label }}</x-portal.status-chip>
                                    @if ($level)
                                        <x-portal.level-chip :level="$level" />
                                    @endif
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </section>

        <div id="tu-entrega" class="min-w-0 scroll-mt-4 lg:col-start-1 lg:row-span-2 lg:row-start-1">
            @if ($open)
                <livewire:student.evidence-show :project="$project" :evidence="$open['evidence']" :key="'entrega-'.$open['evidence']->id" />
            @else
                <section class="rounded-[10px] border border-innov-ink bg-white p-5">
                    <x-portal.empty-state>Tu docente todavía no ha puesto actividades.</x-portal.empty-state>
                </section>
            @endif
        </div>

        <section class="flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-5 lg:col-start-2 lg:row-start-2">
            <h2 class="text-xl font-extrabold text-innov-purple">Comentarios del docente</h2>
            @forelse ($comments as $comment)
                <div class="flex flex-col gap-1 rounded-[10px] bg-innov-bg px-4 py-3">
                    <p class="line-clamp-2 text-sm font-extrabold">{{ $comment['activity']->description }}</p>
                    @if ($comment['evaluation']->feedback)
                        <p class="text-base font-medium break-words">{{ $comment['evaluation']->feedback }}</p>
                    @endif
                    <x-evaluation-feedback-document :attachment="$comment['evaluation']->attachment" />
                    @if ($comment['evaluation']->evaluated_at)
                        <p class="text-sm font-medium text-innov-muted">{{ $date($comment['evaluation']->evaluated_at) }}</p>
                    @endif
                </div>
            @empty
                <x-portal.empty-state>Aquí verás los comentarios de tu docente.</x-portal.empty-state>
            @endforelse
        </section>
    </div>

    <div class="grid grid-cols-1 items-start gap-5 md:grid-cols-2">
        <livewire:student.forum-thread-list :project="$project" />

        <div class="flex flex-col gap-5">
            <div id="chat-individual" class="scroll-mt-4">
                <livewire:shared.private-chat-panel :project="$project" type="individual" :student="auth()->user()" :key="'chat-individual-'.$project->id" />
            </div>

            @if ($myTeam)
                <div id="chat-team" class="scroll-mt-4">
                    <livewire:shared.private-chat-panel :project="$project" type="team" :team="$myTeam" :key="'chat-team-'.$myTeam->id" />
                </div>
            @endif
        </div>
    </div>
</div>
