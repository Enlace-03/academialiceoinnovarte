<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Mis proyectos</h1>

    @if (! $hasProjects)
        <x-portal.empty-state>Todavía no hay proyectos disponibles para tu ciclo.</x-portal.empty-state>
    @else
        <div class="flex flex-wrap gap-2.5">
            @php $pills = ['' => 'Todos'] + array_map(fn ($type) => $type['plural'], $types) + ['terminados' => 'Terminados']; @endphp
            @foreach ($pills as $value => $label)
                @php $selected = $active === $value; @endphp
                <button type="button" wire:click="showOnly('{{ $value }}')" aria-pressed="{{ $selected ? 'true' : 'false' }}"
                    @class([
                        'cursor-pointer rounded-[30px] border px-5 py-[5px] text-sm font-extrabold max-sm:min-h-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-purple',
                        'border-innov-title bg-innov-title text-white' => $selected,
                        'border-innov-purple bg-white text-innov-purple hover:bg-innov-bg' => ! $selected,
                    ])>{{ $label }}</button>
            @endforeach
        </div>

        <p class="rounded-[10px] border border-innov-purple bg-innov-purple-soft px-5 py-3 text-base font-medium">
            Tu avance sube cuando entregas tus actividades y participas en el foro y en el chat.
        </p>

        @forelse ($projects as $project)
            @php
                $summary = $summaries[$project->id];
                $chip = $summary->chip();
                $meta = collect([
                    $project->createdBy ? 'Docente: '.$project->createdBy->name : null,
                    $summary->nextDue ? 'Entrega: '.$summary->nextDue->locale('es')->translatedFormat('j \d\e F') : null,
                ])->filter()->join(' · ');
            @endphp
            <x-portal.project-row wire:key="proyecto-{{ $project->id }}" :project="$project" :student="auth()->user()"
                :percent="$progressByProject->get($project->id)?->progress_pct ?? 0"
                :href="route('student.projects.show', $project->uuid)"
                :action="$summary->finished ? 'Ver proyecto' : 'Continuar proyecto'"
                :question="$project->guiding_question" :meta="$meta ?: null">
                @if ($chip)
                    <x-portal.status-chip :tone="$chip['tone']">{{ $chip['label'] }}</x-portal.status-chip>
                @endif
            </x-portal.project-row>
        @empty
            <x-portal.empty-state>{{ $active === 'terminados' ? 'Todavía no tienes proyectos terminados.' : 'No hay proyectos en esta lista.' }}</x-portal.empty-state>
        @endforelse
    @endif
</div>
