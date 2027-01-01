<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-portal.breadcrumb :items="['Institución' => route('portal.home')]" current="Docentes" />
        <div class="flex flex-wrap items-center gap-3">
            <x-portal.search-input label="Buscar docente" class="max-w-xs sm:w-64" />
            @can('createTeacher', \App\Models\User::class)
                <x-portal.button size="md" x-on:click="$dispatch('teacher-form')" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Agregar docente</x-portal.button>
            @endcan
        </div>
    </div>

    @if (session('directory-notice'))
        <p role="status" class="rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 font-medium">{{ session('directory-notice') }}</p>
    @endif

    @if ($teachers->isEmpty())
        <x-portal.empty-state>{{ $search !== '' ? "No encontramos docentes con “{$search}”." : 'Todavía no hay docentes activos.' }}</x-portal.empty-state>
    @else
        <div class="grid gap-5 xl:grid-cols-2">
            @foreach ($teachers as $teacher)
                @php
                    $mine = $teacher->id === auth()->id();
                    $grades = $teacher->gradeAssignments->map(fn ($a) => $a->schoolGrade->level)->unique()->sort()->join(', ');
                @endphp
                <article wire:key="docente-{{ $teacher->id }}" class="flex min-w-0 flex-col gap-4 rounded-[10px] border border-innov-ink bg-white p-4 sm:flex-row">
                    <x-portal.photo-tile :user="$teacher" class="size-32 sm:h-[185px] sm:w-[148px]" />
                    <div class="flex min-w-0 flex-1 flex-col justify-center gap-2">
                        <div>
                            <h2 class="text-lg font-extrabold break-words">{{ $teacher->name }}{{ $mine ? ' (tú)' : '' }}</h2>
                            @if ($teacher->teacherProfile?->title)
                                <p class="font-medium">{{ $teacher->teacherProfile->title }}</p>
                            @endif
                        </div>
                        @if ($teacher->teacherProfile?->bio)
                            <p class="line-clamp-2 font-medium">{{ $teacher->teacherProfile->bio }}</p>
                        @endif
                        <p class="font-extrabold text-innov-purple">{{ $grades === '' ? 'Sin grupos asignados' : "Grupos: {$grades}" }}</p>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($mine)
                                <x-portal.button :href="route('profile.show')" class="max-sm:min-h-11">Editar mi perfil</x-portal.button>
                            @else
                                <x-portal.button :href="route('portal.teachers.show', $teacher)" class="max-sm:min-h-11" aria-label="Ver perfil de {{ $teacher->name }}">Ver perfil</x-portal.button>
                                @can('updateTeacher', $teacher)
                                    <x-portal.button variant="secondary" x-on:click="$dispatch('teacher-form', { uuid: '{{ $teacher->uuid }}' })" class="max-sm:min-h-11" aria-label="Editar a {{ $teacher->name }}">Editar</x-portal.button>
                                @endcan
                                @can('deactivateTeacher', $teacher)
                                    <x-portal.button variant="danger-outline" wire:click="askDelete('{{ $teacher->uuid }}')" class="max-sm:min-h-11" aria-label="Eliminar a {{ $teacher->name }}">Eliminar</x-portal.button>
                                @endcan
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if ($total > $teachers->count())
        <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
    @endif

    @if ($toDelete)
        <x-portal.person-delete title="Eliminar docente" :user="$toDelete" :detail="$toDelete->teacherProfile?->title" confirm="delete" />
    @endif

    @can('createTeacher', \App\Models\User::class)
        <livewire:directory.teacher-form />
    @endcan
</div>
