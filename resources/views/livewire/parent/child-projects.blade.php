<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Proyectos del estudiante</h1>

    @if (! $child)
        <x-portal.empty-state>No tienes estudiantes vinculados todavía.</x-portal.empty-state>
    @else
        <x-portal.child-selector :children="$children" :child="$child" />

        <p class="rounded-[10px] border border-innov-purple bg-innov-purple-soft px-5 py-3 text-base font-medium">
            Aquí ves en qué está trabajando el estudiante. Solo el estudiante puede editar y entregar.
        </p>

        @forelse ($projects as $project)
            @php
                $summary = $summaries[$project->id];
                $meta = collect([
                    $project->createdBy ? 'Docente: '.$project->createdBy->name : null,
                    $summary->nextDue ? 'Fecha de entrega: '.$summary->nextDue->locale('es')->translatedFormat('j \d\e F') : null,
                ])->filter()->join(' · ');
            @endphp
            <x-portal.project-row wire:key="proyecto-{{ $child->id }}-{{ $project->id }}" :project="$project" :student="$child" wide
                :percent="$progressByProject->get($project->id)?->progress_pct ?? 0"
                :href="route('parent.child.project.show', ['child' => $child, 'project' => $project])"
                action="Ver proyecto" :meta="$meta ?: null">
                <x-portal.status-chip :tone="$summary->finished ? 'green' : 'yellow'">{{ $summary->finished ? 'Terminado' : 'En desarrollo' }}</x-portal.status-chip>
            </x-portal.project-row>
        @empty
            <x-portal.empty-state>Todavía no hay proyectos para su ciclo.</x-portal.empty-state>
        @endforelse
    @endif
</div>
