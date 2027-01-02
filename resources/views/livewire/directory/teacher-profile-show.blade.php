<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="['Institución' => route('portal.home'), 'Docentes' => route('portal.teachers')]" current="Perfil" />

    <section class="flex flex-col gap-5 rounded-[10px] border border-innov-ink bg-white p-5 sm:flex-row">
        <x-portal.photo-tile :user="$teacher" class="size-32 sm:h-[185px] sm:w-[148px]" />
        <div class="flex min-w-0 flex-1 flex-col justify-center gap-2">
            <h1 class="text-2xl font-extrabold break-words">{{ $teacher->name }}</h1>
            @if ($profile?->title)
                <p class="font-medium">{{ $profile->title }}</p>
            @endif
            @if ($directed !== '')
                <p class="font-extrabold text-innov-purple">Director de grupo: grado {{ $directed }}</p>
            @endif
            <div class="flex flex-wrap gap-3">
                @if (app(\App\Modules\Community\Support\ContactDirectory::class)->canTalk(auth()->user(), $teacher))
                    <x-portal.button size="md" :href="route('portal.chat', ['con' => $teacher->uuid])" class="max-sm:min-h-11">Escribir</x-portal.button>
                @endif
                @can('updateTeacher', $teacher)
                    <x-portal.button size="md" x-on:click="$dispatch('teacher-form', { uuid: '{{ $teacher->uuid }}' })" class="max-sm:min-h-11">Editar</x-portal.button>
                @endcan
                @if ($canReset)
                    <x-portal.button variant="secondary" size="md" x-on:click="$dispatch('reset-access')" class="max-sm:min-h-11">Restablecer contraseña</x-portal.button>
                @endif
            </div>
        </div>
    </section>

    @can('updateTeacher', $teacher)
        <livewire:directory.teacher-form />
    @endcan

    @if ($canReset)
        <livewire:directory.access-reset :subject="$teacher->uuid" :key="'acceso-'.$teacher->id" />
    @endif

    <div class="grid items-start gap-5 md:grid-cols-2">
        <x-portal.card title="Información">
            <div>
                <p class="font-extrabold">Campo de pensamiento</p>
                <p class="font-medium text-innov-muted">{{ $profile?->thinkingField?->name ?? 'Sin registrar' }}</p>
            </div>
        </x-portal.card>

        <x-portal.card title="Grupos a cargo">
            @forelse ($byCycle as $assignments)
                <x-portal.cycle-row :cycle="$assignments->first()->schoolGrade->cycle" prefix="{{ $assignments->count() > 1 ? 'Grados ' : 'Grado ' }}" :grades="$assignments->map(fn ($a) => $a->schoolGrade->level)->join(', ')" />
            @empty
                <x-portal.empty-state>Sin grupos asignados.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        <x-portal.card title="Sobre el docente">
            <p class="font-medium whitespace-pre-line break-words">{{ $profile?->bio ?? 'Todavía no hay descripción.' }}</p>
            <div>
                <p class="font-extrabold">Proyectos que acompaña</p>
                @forelse ($projects as $project)
                    @if ($project['url'])
                        <a href="{{ $project['url'] }}" class="block font-medium text-innov-purple underline">{{ $project['title'] }}</a>
                    @else
                        <p class="font-medium text-innov-muted">{{ $project['title'] }}</p>
                    @endif
                @empty
                    <p class="font-medium text-innov-muted">Todavía no hay proyectos publicados.</p>
                @endforelse
                @if ($moreProjects > 0)
                    <p class="font-medium text-innov-muted">y {{ $moreProjects }} más</p>
                @endif
            </div>
        </x-portal.card>

        @if ($authorizations !== null)
            <x-portal.card title="Permisos">
                <x-portal.authorization-list :summary="$authorizations" />
            </x-portal.card>
        @endif
    </div>
</div>
