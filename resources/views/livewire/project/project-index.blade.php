<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-portal.breadcrumb :items="['Recursos pedagógicos' => route('portal.resources', 'abp')]" current="Proyectos creados" />
        @can('create', \App\Modules\Project\Models\Project::class)
            <x-portal.button size="md" :href="route('portal.projects.create')" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Crear proyecto</x-portal.button>
        @endcan
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar proyectos">
        @php $filters = ['todos' => 'Todos'] + collect(\App\Modules\Project\Support\ProjectTypes::ALL)->map(fn ($t) => $t['plural'])->all() + ['cerrados' => 'Cerrados']; @endphp
        @foreach ($filters as $key => $text)
            <button type="button" wire:click="showOnly('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                @class(['min-h-11 cursor-pointer rounded-[40px] border border-innov-title px-4 text-sm font-extrabold sm:min-h-8', 'bg-innov-title text-white' => $filter === $key, 'text-innov-title' => $filter !== $key])>{{ $text }}</button>
        @endforeach
    </div>

    @if (session('project-notice'))
        <p role="status" class="rounded-[10px] border border-innov-green bg-innov-green-pale px-4 py-3 font-medium">{{ session('project-notice') }}</p>
    @endif

    @forelse ($projects as $project)
        @php
            $state = \App\Modules\Project\Support\ProjectState::of($project);
            $meta = collect([
                $project->schoolGrade ? 'Grado '.$project->schoolGrade->level : ($project->cycle ? 'Ciclo '.$project->cycle->name : null),
                $project->thinkingFields->first()?->name,
                $project->closes_on ? 'Cierra: '.$project->closes_on->locale('es')->translatedFormat('j \d\e F') : null,
                $showAuthor ? $project->createdBy?->name : null,
            ])->filter()->implode(' · ');
            $waiting = $pending[$project->id] ?? 0;
        @endphp
        <article wire:key="proyecto-{{ $project->id }}" class="flex min-w-0 flex-col gap-2 rounded-[10px] border border-innov-ink bg-white p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-portal.project-type-chip :type="$project->type" />
                <x-portal.status-chip :tone="$state['tone']">{{ $state['label'] }}</x-portal.status-chip>
            </div>
            <h2 class="text-lg font-extrabold break-words">{{ $project->title }}</h2>
            <p class="font-medium break-words">{{ $meta }}</p>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="font-extrabold">
                    @if ($pending !== null)
                        {{ $waiting === 0 ? 'Nada por calificar' : $waiting.($waiting === 1 ? ' entrega por calificar' : ' entregas por calificar') }}
                    @endif
                </p>
                <div class="flex flex-wrap gap-2">
                    @can('update', $project)
                        <x-portal.button variant="secondary" size="md" :href="route('portal.projects.edit', $project)" :navigate="false" class="max-sm:min-h-11" aria-label="Editar {{ $project->title }}">Editar</x-portal.button>
                    @endcan
                    <x-portal.button size="md" :href="route('portal.projects.submissions', $project)" class="max-sm:min-h-11" aria-label="Ver entregas de {{ $project->title }}">Ver entregas</x-portal.button>
                </div>
            </div>
        </article>
    @empty
        <x-portal.empty-state>No hay proyectos en esta lista.</x-portal.empty-state>
    @endforelse

    @if ($total > $projects->count())
        <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
    @endif
</div>
