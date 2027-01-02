<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Escritorio</h1>

    @if ($video['poster'] ?? null)
        <x-innovartec-video :src="($video['src'] ?? null) ? asset($video['src']) : null" :poster="asset($video['poster'])" label="Mensaje en video" />
    @endif

    <x-portal.message-banner :role="$role" />

    @if ($pendingAuthorizations)
        <a href="{{ route('profile.show') }}#autorizaciones" wire:navigate class="rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 font-extrabold">Tienes autorizaciones por responder</a>
    @endif

    <div class="grid items-start gap-5 md:grid-cols-2">
        <x-portal.card title="Calendario escolar" icon="calendar" :href="route('portal.calendar')">
            <x-portal.mini-calendar :marks="$monthMarks" />
        </x-portal.card>

        @if ($links !== [] && $role === 'teacher')
            <x-portal.card title="Sistema de evaluación" icon="file">
                <div class="grid gap-2.5 sm:grid-cols-2">
                    @foreach ($links as $label => $url)
                        <a href="{{ $url }}" class="rounded-[5px] bg-innov-bg px-3.5 py-2 font-extrabold text-innov-purple hover:bg-innov-lilac">{{ $label }}</a>
                    @endforeach
                </div>
            </x-portal.card>
        @endif

        <x-portal.card title="Metas de aprendizaje" icon="trophy" :href="route('portal.goals')">
            <x-portal.lilac-links columns="" :links="collect(config('library.topics'))->mapWithKeys(fn ($topic, $key) => [$topic['name'] => route('portal.goals', ['campo' => $key])])->all()" />
        </x-portal.card>

        @if ($role === 'director')
            <x-portal.card title="Sistema de evaluación" icon="file">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-2.5">
                    <span class="min-w-0 flex-1 font-extrabold">Sistema institucional de evaluación</span>
                    @if ($sie)
                        <x-portal.button :href="route('portal.evaluation')" class="max-sm:min-h-11">Abrir PDF</x-portal.button>
                    @else
                        <x-portal.button :href="route('portal.evaluation')" variant="secondary" class="border-dashed max-sm:min-h-11">Subir PDF</x-portal.button>
                    @endif
                </div>
            </x-portal.card>

            <x-portal.card title="Docentes" icon="teacher" :href="route('portal.teachers')">
                @forelse ($teachers as $teacher)
                    <a href="{{ route('portal.teachers.show', $teacher) }}" wire:navigate class="flex items-center gap-3 rounded-lg hover:bg-innov-bg">
                        <x-portal.avatar :user="$teacher" class="size-10" />
                        <span class="font-extrabold">{{ $teacher->name }}</span>
                    </a>
                @empty
                    <x-portal.empty-state>Todavía no hay docentes activos.</x-portal.empty-state>
                @endforelse
            </x-portal.card>
        @endif

        <x-portal.card title="Grupos" icon="groups" :href="route('portal.groups')">
            @foreach ($cycles as $cycle)
                @php $first = $cycle->schoolGrades->first(); @endphp
                <a href="{{ route('portal.groups', $first ? ['grado' => $first->level] : []) }}" wire:navigate class="rounded-[5px] hover:opacity-80">
                    <x-portal.cycle-row :cycle="$cycle" :grades="$cycle->schoolGrades->pluck('level')->join(', ')" />
                </a>
            @endforeach
        </x-portal.card>

        <x-portal.card title="Foros" icon="forum" :href="route('portal.forums')">
            @if ($staffPosts->isNotEmpty())
                @foreach ($staffPosts as $post)
                    <a href="{{ route('portal.staff-posts.show', $post) }}" wire:navigate class="block rounded-lg hover:bg-innov-bg">
                        <span class="block font-extrabold">{{ $post->title }}</span>
                        <span class="block text-sm font-medium">{{ \App\Modules\Community\Support\StaffPostTypes::ALL[$post->type]['label'] }}</span>
                    </a>
                @endforeach
            @elseif ($role === 'director')
                <x-portal.empty-state>Aún no has publicado nada para los docentes.</x-portal.empty-state>
            @else
                @forelse ($threads as $thread)
                    <a href="{{ route('portal.forums.show', $thread) }}" wire:navigate class="block rounded-lg hover:bg-innov-bg">
                        <span class="block font-extrabold">{{ $thread->title }}</span>
                        <span class="block text-sm font-medium">{{ \App\Modules\Community\Support\ForumListing::audienceLabel($thread) }}</span>
                    </a>
                @empty
                    <x-portal.empty-state>No hay foros todavía.</x-portal.empty-state>
                @endforelse
            @endif
        </x-portal.card>

        <x-portal.card title="Chat" icon="chat" :href="$chatUrl" :navigate="false">
            @forelse ($chats as $chat)
                @php $url = $projectUrl($chat->project_id); @endphp
                <a @if ($url) href="{{ $url }}" @endif class="block min-w-0 rounded-lg hover:bg-innov-bg">
                    <span class="block font-extrabold">{{ $chat->student?->name ?? $chat->team?->name }} · {{ $chat->project->title }}</span>
                    <span class="block truncate text-sm font-medium">{{ $chat->messages->where('is_hidden', false)->last()?->content }}</span>
                </a>
            @empty
                <x-portal.empty-state>No hay conversaciones para mostrar.</x-portal.empty-state>
            @endforelse
        </x-portal.card>
    </div>

    @if ($role === 'teacher')
        <div class="grid items-start gap-5 md:grid-cols-3">
            <x-portal.card title="Documentos" icon="file">
                <x-portal.lilac-links columns="" :links="['Institucionales' => route('portal.documents', 'institucionales'), 'Pedagógicos' => route('portal.documents', 'pedagogicos')]" />
            </x-portal.card>
            <x-portal.card title="Recursos" icon="flask">
                <x-portal.lilac-links columns="" :links="['ABP' => route('portal.resources', 'abp'), 'Talleres de tiempo libre' => route('portal.resources', 'talleres'), 'Cátedra de desarrollo' => route('portal.resources', 'catedra')]" />
            </x-portal.card>
            <x-portal.card title="Biblioteca digital" icon="book" :href="route('portal.library')">
                <x-portal.lilac-links columns="grid-cols-2" :links="collect(\App\Modules\Library\Support\LibraryPalette::TYPES)->mapWithKeys(fn ($type) => [$type['plural'] => route('portal.library.list', $type['slug'])])->all()" />
            </x-portal.card>
        </div>
    @else
        <x-portal.library-card />
    @endif
</div>
