<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Escritorio</h1>

    <x-innovartec-video :src="config('innovartec.mission_video') ? asset(config('innovartec.mission_video')) : null"
        :poster="asset('images/innovartec/video-mision-portada.webp')" label="Video de misión" />

    <x-portal.message-banner role="student" />

    <section class="flex flex-col items-center gap-5 rounded-[10px] border border-innov-purple bg-innov-purple-soft px-6 sm:flex-row">
        <div class="flex-1 py-4">
            <p class="text-xl font-extrabold text-innov-purple">¡Hola!</p>
            <p class="text-lg font-medium">En esta sección encontrarás tus proyectos, próximas entregas y tu progreso. Explora, crea y sigue aprendiendo.</p>
        </div>
        <img src="{{ asset('images/innovartec/portal/mascotas-hola.webp') }}" alt="" class="h-[121px] w-auto shrink-0 self-end">
    </section>

    <section class="flex flex-wrap items-center justify-between gap-4 rounded-[10px] border border-innov-orange bg-innov-orange-soft px-6 py-4">
        <div class="min-w-0">
            @if ($next)
                <a href="{{ route('student.evidence.show', ['project' => $next['project'], 'evidence' => $next['evidence']]) }}" wire:navigate class="block text-xl font-extrabold hover:underline">
                    Próxima entrega: {{ $next['evidence']->description }}
                </a>
                <p class="font-medium">{{ $next['project']->title }} · {{ $next['due_date']->format('d/m/Y') }}</p>
            @else
                <p class="text-xl font-extrabold">No tienes entregas pendientes</p>
            @endif
        </div>
        <x-portal.button :href="route('portal.calendar')" size="md">Ver calendario</x-portal.button>
    </section>

    <div class="grid gap-5 md:grid-cols-2">
        <x-portal.card title="Calendario" icon="calendar" :href="route('portal.calendar')">
            <x-portal.mini-calendar :marks="$monthMarks" />
        </x-portal.card>

        <x-portal.card title="Mis proyectos" icon="trophy" :href="route('student.projects.index')">
            @forelse ($projects as $entry)
                <a href="{{ route('student.projects.show', $entry['project']->uuid) }}" wire:navigate class="flex items-center gap-3.5 rounded-lg hover:bg-innov-bg">
                    <img src="{{ asset('images/innovartec/portal/proyecto-portada.webp') }}" alt="" class="h-24 w-[76px] shrink-0 rounded-lg object-cover">
                    <span class="flex min-w-0 flex-1 flex-col gap-1.5">
                        <span class="font-extrabold">{{ $entry['project']->title }}</span>
                        @if ($entry['project']->createdBy)
                            <span class="text-sm font-medium">Docente: {{ $entry['project']->createdBy->name }}</span>
                        @endif
                        @if ($student->isInEarlyCycle())
                            <x-progress-stars :percent="$entry['progress']" />
                        @else
                            <x-portal.progress-bar :percent="$entry['progress']" />
                        @endif
                        @if ($entry['due'])
                            <x-portal.due-chip :date="$entry['due']" />
                        @endif
                    </span>
                </a>
            @empty
                <x-portal.empty-state>Todavía no hay proyectos disponibles para tu ciclo.</x-portal.empty-state>
            @endforelse
        </x-portal.card>
    </div>

    <x-portal.library-card />

    @if ($fields->isNotEmpty())
        <x-portal.card title="Avance por campo de pensamiento">
            <x-thinking-field-progress portal :fields="$fields" :use-stars="$student->isInEarlyCycle()" />
        </x-portal.card>
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        <x-portal.card title="Foros" icon="forum">
            @forelse ($threads as $thread)
                <a href="{{ route('student.forum.show', ['project' => $thread->project, 'thread' => $thread]) }}" wire:navigate class="block rounded-lg hover:bg-innov-bg">
                    <span class="block font-extrabold">{{ $thread->title }}</span>
                    <span class="block text-sm font-medium">{{ $thread->project->title }}</span>
                </a>
            @empty
                <x-portal.empty-state>Aún no hay foros en tus proyectos.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        <x-portal.card title="Chat" icon="chat" :href="route('student.chat')">
            @if ($groupMessage)
                <a href="{{ route('student.chat') }}" wire:navigate class="block rounded-lg hover:bg-innov-bg">
                    <span class="block font-extrabold">Chat de mi grupo</span>
                    <span class="block truncate text-sm font-medium">{{ $groupMessage->user->name }}: {{ $groupMessage->content }}</span>
                </a>
            @endif
            @foreach ($privateThreads as $thread)
                <a href="{{ route('student.projects.show', $thread->project->uuid) }}#chat-individual" class="block rounded-lg hover:bg-innov-bg">
                    <span class="block font-extrabold">Chat de {{ $thread->project->title }}</span>
                    <span class="block truncate text-sm font-medium">{{ $thread->messages->where('is_hidden', false)->last()?->content ?? 'Sin mensajes todavía' }}</span>
                </a>
            @endforeach
            @if (! $groupMessage && $privateThreads->isEmpty())
                <x-portal.empty-state>Todavía no hay mensajes.</x-portal.empty-state>
            @endif
        </x-portal.card>
    </div>
</div>
