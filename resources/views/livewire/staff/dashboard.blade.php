<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Escritorio</h1>

    @if ($video['poster'] ?? null)
        <x-innovartec-video :src="($video['src'] ?? null) ? asset($video['src']) : null" :poster="asset($video['poster'])" label="Mensaje en video" />
    @endif

    <x-portal.message-banner :role="$role" />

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

            <x-portal.card title="Docentes" icon="groups">
                @forelse ($teachers as $teacher)
                    <div class="flex items-center gap-3">
                        <x-portal.avatar :user="$teacher" class="size-10" />
                        <span class="font-extrabold">{{ $teacher->name }}</span>
                    </div>
                @empty
                    <x-portal.empty-state>Todavía no hay docentes activos.</x-portal.empty-state>
                @endforelse
            </x-portal.card>
        @endif

        <x-portal.card title="Grupos" icon="groups" :href="$groupsUrl" :navigate="false">
            @foreach ($cycles as $cycle)
                <div class="flex items-center justify-between gap-3 rounded-[5px] border px-3 py-1 font-extrabold {{ [1 => 'border-innov-blue bg-innov-blue-soft text-innov-blue-ink', 2 => 'border-innov-orange bg-innov-orange-soft text-innov-orange-strong', 3 => 'border-innov-green bg-innov-green-soft text-innov-green-ink', 4 => 'border-innov-teal bg-innov-teal-soft text-innov-teal-ink'][$cycle->order] ?? 'border-innov-line' }}">
                    <span>{{ $cycle->name }}</span>
                    <span class="text-innov-ink">{{ $cycle->schoolGrades->pluck('level')->join(', ') }}</span>
                </div>
            @endforeach
        </x-portal.card>

        <x-portal.card title="Foros" icon="forum">
            @forelse ($threads as $thread)
                @php $url = $projectUrl($thread->project_id); @endphp
                <a @if ($url) href="{{ $url }}" @endif class="block rounded-lg hover:bg-innov-bg">
                    <span class="block font-extrabold">{{ $thread->title }}</span>
                    <span class="block text-sm font-medium">{{ $thread->project->title }}</span>
                </a>
            @empty
                <x-portal.empty-state>No hay foros todavía.</x-portal.empty-state>
            @endforelse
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
