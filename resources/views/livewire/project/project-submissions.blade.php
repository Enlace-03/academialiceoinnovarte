@php
    $state = \App\Modules\Project\Support\ProjectState::of($project);
    $date = fn ($d) => $d?->locale('es')->translatedFormat('j \d\e F');
@endphp
<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="['Proyectos creados' => route('portal.projects')]" current="Entregas" />

    <header class="flex min-w-0 flex-col gap-2 rounded-[10px] border border-innov-ink bg-white p-4 sm:p-5">
        <div class="flex flex-wrap gap-2">
            <x-portal.project-type-chip :type="$project->type" />
            <x-portal.status-chip :tone="$state['tone']">{{ $state['label'] }}</x-portal.status-chip>
        </div>
        <h1 class="text-xl font-extrabold break-words">{{ $project->title }}</h1>
        <p class="font-medium break-words">{{ collect([
            $project->schoolGrade ? 'Grado '.$project->schoolGrade->level : null,
            $project->closes_on ? 'Cierra: '.$date($project->closes_on) : null,
            $project->rubric ? 'Rúbrica: '.$project->rubric->name : null,
        ])->filter()->implode(' · ') }}</p>

        @if ($activities->isNotEmpty())
            <label class="flex flex-col gap-1 text-sm font-extrabold">
                Actividad
                <select wire:model.live="activity" class="w-full min-w-0 rounded-[10px] border border-innov-muted bg-white px-3 py-2 text-base font-medium">
                    @foreach ($activities as $item)
                        <option value="{{ $item->uuid }}" @selected($current?->is($item))>{{ \Illuminate\Support\Str::limit($item->description, 80) }}{{ $item->due_date ? ' · Entrega: '.$date($item->due_date) : '' }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </header>

    <section class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4 sm:p-5">
        <h2 class="text-lg font-extrabold text-innov-purple">Entregas de los estudiantes</h2>
        <ul class="flex flex-col gap-3">
            @forelse ($rows as $row)
                @php $submission = $row['submission']; @endphp
                <li wire:key="fila-{{ $row['student']->id }}" class="flex flex-wrap items-center gap-3 rounded-[10px] border border-innov-line p-3">
                    <div class="min-w-0 flex-1 basis-48">
                        <p class="font-extrabold break-words">{{ $row['student']->name }}</p>
                        <p class="text-sm font-medium">
                            @if ($submission)
                                {{ collect([\App\Modules\Assessment\Support\SubmissionSummary::for($submission), $date($submission->submitted_at?->copy()->setTimezone(config('innovartec.timezone')))])->filter()->implode(' · ') }}
                            @else
                                Todavía no ha entregado
                            @endif
                        </p>
                    </div>
                    @switch($row['state'])
                        @case('submitted')
                            <x-portal.status-chip tone="green">Entregada</x-portal.status-chip>
                            @break
                        @case('evaluated')
                            <x-portal.status-chip tone="blue">Calificada</x-portal.status-chip>
                            <x-portal.level-chip :level="$row['level']" empty="Sin nivel" />
                            @break
                        @case('returned')
                            <x-portal.status-chip tone="yellow">Devuelta</x-portal.status-chip>
                            @break
                        @default
                            <x-portal.status-chip tone="orange">Sin entregar</x-portal.status-chip>
                    @endswitch

                    @if ($canRegister)
                        @if ($submission)
                            <x-portal.button :variant="$row['state'] === 'submitted' ? 'primary' : 'secondary'" :href="route('portal.evaluate.show', $submission)" class="max-sm:min-h-11" aria-label="{{ $row['state'] === 'submitted' ? 'Calificar a' : 'Ver calificación de' }} {{ $row['student']->name }}">{{ $row['state'] === 'submitted' ? 'Calificar' : 'Ver calificación' }}</x-portal.button>
                        @elseif ($row['student']->is_active)
                            <x-portal.button variant="secondary" wire:click="askRegister('{{ $row['student']->uuid }}')" class="max-sm:min-h-11" aria-label="Registrar la entrega de {{ $row['student']->name }}">Registrar entrega</x-portal.button>
                        @endif
                    @endif
                </li>
            @empty
                <li><x-portal.empty-state>{{ $current ? 'Este proyecto no tiene estudiantes todavía.' : 'Este proyecto no tiene actividades.' }}</x-portal.empty-state></li>
            @endforelse
        </ul>
    </section>

    @if ($toRegister)
        <x-portal.modal title="Registrar entrega" icon="check" close="$wire.close()">
            <p class="font-extrabold break-words">{{ $toRegister->name }}</p>
            <p class="font-medium">¿Entregó este trabajo en clase?</p>
            <label class="flex flex-col gap-1 text-sm font-extrabold">
                Nota (opcional)
                <textarea wire:model="note" rows="3" maxlength="2000" class="w-full rounded-[10px] border border-innov-muted px-3 py-2 text-base font-medium"></textarea>
            </label>
            @error('note') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror

            @if ($hasDraft)
                <p class="rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 text-sm font-medium">Este estudiante tiene un borrador sin entregar. Si registras la entrega, su borrador se borra y no se puede recuperar.</p>
                <label class="flex min-h-11 items-center gap-3 font-medium">
                    <input type="checkbox" wire:model="replaceDraft" class="size-5 shrink-0 accent-innov-purple">
                    Reemplazar el borrador del estudiante
                </label>
                @error('replaceDraft') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
            @endif

            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" x-on:click="$wire.close()" class="max-sm:min-h-11">Cancelar</x-portal.button>
                <x-portal.button size="md" wire:click="register" wire:loading.attr="disabled" class="max-sm:min-h-11">Registrar</x-portal.button>
            </div>
        </x-portal.modal>
    @endif
</div>
