<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="array_filter([
        'Institución' => route('portal.home'),
        'Grupos' => route('portal.groups'),
        ($student->schoolGrade ? 'Grado '.$student->schoolGrade->level : '') => $student->schoolGrade ? route('portal.groups', ['grado' => $student->schoolGrade->level]) : null,
    ])" current="Perfil" />

    <section class="flex flex-col gap-5 rounded-[10px] border border-innov-ink bg-white p-5 sm:flex-row">
        <x-portal.photo-tile :user="$student" class="size-32 sm:h-[185px] sm:w-[148px]" />
        <div class="flex min-w-0 flex-1 flex-col justify-center gap-2">
            <h1 class="text-2xl font-extrabold break-words">{{ $student->name }}</h1>
            <p class="font-medium">{{ collect([$student->schoolGrade ? 'Grado '.$student->schoolGrade->level : 'Sin grado', $student->schoolGrade?->cycle?->name])->filter()->join(' · ') }}</p>
            @if ($director)
                <p class="font-extrabold text-innov-purple">Director de grupo: {{ $director->name }}</p>
            @endif
            <div class="flex flex-wrap gap-3">
                @if (app(\App\Modules\Community\Support\ContactDirectory::class)->canTalk(auth()->user(), $student))
                    <x-portal.button size="md" :href="route('portal.chat', ['con' => $student->uuid])" class="max-sm:min-h-11">Escribir</x-portal.button>
                @endif
                @can('send', [\App\Modules\Assessment\Models\Observation::class, $student])
                    <x-portal.button variant="secondary" size="md" :href="route('portal.agenda', ['nueva' => $student->uuid])" class="max-sm:min-h-11">Nueva nota</x-portal.button>
                @endcan
                @can('viewAny', \App\Modules\Assessment\Models\Observation::class)
                    <x-portal.button variant="secondary" size="md" :href="route('portal.agenda', ['estudiante' => $student->uuid])" class="max-sm:min-h-11">Ver agenda</x-portal.button>
                @endcan
                @can('updateStudent', $student)
                    <x-portal.button size="md" x-on:click="$dispatch('student-form', { uuid: '{{ $student->uuid }}' })" class="max-sm:min-h-11">Editar</x-portal.button>
                @endcan
                @can('deactivateStudent', $student)
                    <x-portal.button variant="danger-outline" size="md" wire:click="askDelete" class="max-sm:min-h-11">Eliminar</x-portal.button>
                @endcan
                @if ($canReset)
                    <x-portal.button variant="secondary" size="md" x-on:click="$dispatch('reset-access')" class="max-sm:min-h-11">Restablecer contraseña</x-portal.button>
                @endif
            </div>
        </div>
    </section>

    @if ($deleting)
        <x-portal.person-delete title="Eliminar estudiante" :user="$student" :detail="$student->schoolGrade?->name" confirm="delete" />
    @endif

    @can('updateStudent', $student)
        <livewire:directory.student-form />
    @endcan

    @if ($canReset)
        <livewire:directory.access-reset :subject="$student->uuid" :key="'acceso-'.$student->id" />
    @endif

    <div class="grid items-start gap-5 md:grid-cols-2">
        <x-portal.card title="Acudiente">
            @forelse ($guardians as $guardian)
                <div class="grid gap-2">
                    <div><p class="font-extrabold">Nombre</p><p class="font-medium text-innov-muted break-words">{{ $guardian['name'] }}</p></div>
                    <div><p class="font-extrabold">Parentesco</p><p class="font-medium text-innov-muted">{{ $guardian['relationship'] }}</p></div>
                </div>
            @empty
                <x-portal.empty-state>Sin acudiente.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        <x-portal.card title="Avance por campo de pensamiento">
            @forelse ($fields as $field)
                <div>
                    <p class="font-medium">{{ $field['thinkingField']->name }}</p>
                    <x-portal.progress-bar :percent="$field['progressPct']" :label="'Avance en '.$field['thinkingField']->name" />
                </div>
            @empty
                <x-portal.empty-state>Todavía no hay avance para mostrar.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        <x-portal.card title="Proyectos">
            @forelse ($projects as $project)
                <div class="flex flex-col gap-1">
                    <p class="font-extrabold">{{ $project->title }}</p>
                    @if ($project->createdBy)
                        <p class="text-sm font-medium text-innov-muted">Docente: {{ $project->createdBy->name }}</p>
                    @endif
                    @if ($progress->has($project->id))
                        <p class="text-sm font-medium">Avance del proyecto</p>
                        <x-portal.progress-bar :percent="$progress[$project->id]->progress_pct" />
                    @else
                        <p class="text-sm text-innov-muted">Todavía no hay avance para mostrar.</p>
                    @endif
                </div>
            @empty
                <x-portal.empty-state>No hay proyectos publicados en su ciclo.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        <x-portal.card :title="$primaryName ? 'Permisos de '.$primaryName : 'Permisos'">
            <x-portal.authorization-list :summary="$authorizations" />
        </x-portal.card>
    </div>
</div>
