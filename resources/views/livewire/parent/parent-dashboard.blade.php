<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Escritorio</h1>

    @if (config('innovartec.desktop_videos.parent.src'))
        <x-innovartec-video :src="asset(config('innovartec.desktop_videos.parent.src'))"
            :poster="asset(config('innovartec.desktop_videos.parent.poster'))" label="Video para familias" />
    @endif

    <x-portal.message-banner role="parent" />

    @if (! $child)
        <x-portal.empty-state>No tienes estudiantes vinculados todavía.</x-portal.empty-state>
    @else
        <x-portal.child-selector :children="$children" :child="$child" />

        <x-portal.agenda-pending :count="$agendaPending" />

        <div class="grid gap-5 md:grid-cols-2">
            <x-portal.card title="Calendario" icon="calendar" :href="route('portal.calendar')">
                <x-portal.mini-calendar :marks="$monthMarks" />
            </x-portal.card>

            <x-portal.card title="Perfil del estudiante" wire:key="perfil-{{ $child->id }}">
                <div class="flex items-center gap-4">
                    <img src="{{ $child->hasPhoto() ? route('students.photo.show', $child) : asset('images/generic-student-avatar.svg') }}" alt="" class="size-[76px] shrink-0 rounded-full object-cover">
                    <div>
                        <p class="font-extrabold">{{ $child->name }}</p>
                        <p class="text-sm font-medium">{{ collect([$child->schoolGrade?->cycle?->name, $child->schoolGrade?->name])->filter()->join(' · ') }}</p>
                        @if ($director = \App\Modules\Identity\Models\TeacherGradeAssignment::directorOf($child->school_grade_id))
                            <p class="text-sm font-extrabold text-innov-purple">Docente asignado: {{ $director->name }}</p>
                        @endif
                    </div>
                </div>

                <x-portal.button variant="secondary" size="md" :href="route('parent.profile', ['hijo' => $child->uuid])" class="max-sm:min-h-11">Ver perfil</x-portal.button>
            </x-portal.card>
        </div>

        <x-portal.card title="Foros" icon="forum" :href="route('portal.forums')">
            @forelse ($publications as $post)
                <a href="{{ route('portal.staff-posts.show', $post) }}" wire:navigate wire:key="pub-{{ $post->uuid }}" class="flex min-h-11 items-center gap-3 rounded-lg hover:bg-innov-bg">
                    <span class="min-w-0">
                        <span class="block truncate font-extrabold">{{ $post->title }}</span>
                        <span class="block text-sm font-medium">{{ \App\Modules\Community\Support\StaffPostTypes::ALL[$post->type]['label'] }}</span>
                    </span>
                </a>
            @empty
                <p class="text-sm font-medium">Todavía no hay publicaciones.</p>
            @endforelse
        </x-portal.card>

        <x-portal.card title="Proyectos" icon="trophy">
            @forelse ($projects as $project)
                @php $due = $upcoming->first(fn ($entry) => $entry['project']->id === $project->id)['due_date'] ?? null; @endphp
                <a href="{{ route('parent.child.project.show', ['child' => $child, 'project' => $project]) }}" wire:navigate class="flex items-center gap-3.5 rounded-lg hover:bg-innov-bg">
                    <x-portal.project-cover :project="$project" class="h-16 w-[76px] rounded-lg" />
                    <span class="min-w-0">
                        <span class="block font-extrabold">{{ $project->title }}</span>
                        @if ($project->createdBy)
                            <span class="block text-sm font-medium">Docente: {{ $project->createdBy->name }}</span>
                        @endif
                        <span class="block text-sm font-medium">{{ $due ? 'Fecha de entrega: '.$due->format('d/m/Y') : 'Sin entregas pendientes' }}</span>
                    </span>
                </a>
            @empty
                <x-portal.empty-state>Todavía no hay proyectos para su ciclo.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        <x-portal.card title="Entregas pendientes">
            @forelse ($upcoming as $entry)
                <div class="flex items-center justify-between gap-4 text-sm">
                    <span>{{ $entry['evidence']->description }} <span class="text-innov-muted">— {{ $entry['phase_name'] }}</span></span>
                    <span class="whitespace-nowrap text-innov-muted">{{ $entry['due_date']->format('d/m/Y') }}</span>
                </div>
            @empty
                <x-portal.empty-state>Sin entregas pendientes por ahora.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        @if ($fields->isNotEmpty())
            <x-portal.card title="Avance por campo de pensamiento" :href="route('parent.child.fields', $child)">
                <x-thinking-field-progress portal :fields="$fields" :use-stars="$child->isInEarlyCycle()" />
            </x-portal.card>
        @endif
    @endif

    @isset($chats)
        @include('livewire.chat.partials.recent', ['title' => 'Mensajes'])
    @endisset

    <x-portal.library-card />
</div>
