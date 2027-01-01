{{-- Requiere $activities, $current y $students (ListsActivityStudents). --}}
<section class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-extrabold text-innov-purple">Estudiantes</h2>
        <p class="text-sm font-extrabold">{{ $students['counts']['calificados'] }} calificados · {{ $students['counts']['pendientes'] }} por calificar</p>
    </div>

    @if ($activities->count() > 1)
        <label class="flex flex-col gap-1 text-sm font-extrabold">
            Proyecto y actividad
            <select wire:model.live="activity" class="w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3 py-2 text-base font-medium">
                @foreach ($activities as $item)
                    <option value="{{ $item->uuid }}" @selected($current?->is($item))>{{ $item->phase->project->title }} · {{ \Illuminate\Support\Str::limit($item->description, 60) }}</option>
                @endforeach
            </select>
        </label>
    @elseif ($current)
        <p class="text-sm font-medium break-words">{{ $current->phase->project->title }} · {{ \Illuminate\Support\Str::limit($current->description, 120) }}</p>
    @endif

    @php $total = $students['counts']['todos']; @endphp
    @if ($total > 0)
        <progress value="{{ $students['counts']['calificados'] }}" max="{{ $total }}" class="h-2 w-full accent-innov-green"
            aria-label="{{ $students['counts']['calificados'] }} de {{ $total }} estudiantes calificados"></progress>
    @endif

    <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar estudiantes">
        @foreach (['pendientes' => 'Por calificar', 'calificados' => 'Calificados', 'todos' => 'Todos'] as $key => $text)
            <button type="button" wire:click="showTab('{{ $key }}')" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}"
                @class(['min-h-11 cursor-pointer rounded-[40px] border border-innov-title px-3.5 text-sm font-extrabold sm:min-h-8', 'bg-innov-title text-white' => $tab === $key, 'text-innov-title' => $tab !== $key])>{{ $text }} ({{ $students['counts'][$key] }})</button>
        @endforeach
    </div>

    <ul class="divide-y divide-innov-line">
        @forelse ($students['rows'] as $row)
            <li wire:key="fila-{{ $row['student']->id }}" class="flex flex-wrap items-center gap-3 py-2.5">
                <x-portal.avatar :user="$row['student']" class="size-10" />
                <span class="min-w-0 flex-1 basis-40 font-extrabold break-words">{{ $row['student']->name }}</span>
                @switch($row['state'])
                    @case('submitted')
                        <x-portal.status-chip>Por calificar</x-portal.status-chip>
                        <x-portal.button :href="route('portal.evaluate.show', $row['submission'])" class="max-sm:min-h-11" aria-label="Evaluar a {{ $row['student']->name }}">Evaluar</x-portal.button>
                        @break
                    @case('evaluated')
                        <x-portal.level-chip :level="$row['level']" empty="Calificada" />
                        <x-portal.button variant="secondary" :href="route('portal.evaluate.show', $row['submission'])" class="max-sm:min-h-11" aria-label="Ver evaluación de {{ $row['student']->name }}">Ver evaluación</x-portal.button>
                        @break
                    @case('returned')
                        <x-portal.status-chip tone="yellow">Devuelta</x-portal.status-chip>
                        <x-portal.button variant="secondary" :href="route('portal.evaluate.show', $row['submission'])" class="max-sm:min-h-11" aria-label="Ver evaluación de {{ $row['student']->name }}">Ver evaluación</x-portal.button>
                        @break
                    @default
                        <x-portal.status-chip>Sin entregar</x-portal.status-chip>
                        <x-portal.button variant="secondary" :href="route('portal.projects.submissions', [$current->phase->project, 'actividad' => $current->uuid])" class="max-sm:min-h-11" aria-label="Registrar la entrega de {{ $row['student']->name }}">Registrar entrega</x-portal.button>
                @endswitch
            </li>
        @empty
            <li class="py-3"><x-portal.empty-state>No hay estudiantes en esta lista.</x-portal.empty-state></li>
        @endforelse
    </ul>
</section>
