@php
    $student = $submission->student;
    $grade = $student->schoolGrade;
    $looks = \App\Modules\Assessment\Support\LevelLook::ALL;
    $labels = ['logro_destacado' => 'Logro destacado', 'logro_esperado' => 'Logro esperado', 'en_proceso' => 'Logro en proceso', 'inicio' => 'Logro inicio'];
    $results = $evaluation?->results->mapWithKeys(fn ($r) => [$r->rubric_criterion_id => $r->rubricLevel]) ?? collect();
@endphp
<div class="flex flex-col gap-5" x-data="{ rubric: false }">
    <x-portal.breadcrumb :items="['Sistema de evaluación' => route('portal.assessment'), 'Evaluar' => route('portal.evaluate', $rubric ? ['rubrica' => $rubric->uuid] : [])]" :current="$student->name" />

    <header class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4 sm:flex-row sm:items-center">
        <x-portal.photo-tile :user="$student" class="size-14" />
        <div class="min-w-0 flex-1">
            <h1 class="text-xl font-extrabold break-words">{{ $student->name }}</h1>
            <p class="font-medium">{{ collect([$grade ? 'Grado '.$grade->level : null, $grade?->cycle?->name, \App\Modules\Assessment\Models\Rubric::PERIODS[$project->semester] ?? null])->filter()->implode(' · ') }}</p>
            @if ($rubric)
                <p class="font-medium break-words">Rúbrica: {{ $rubric->name }}@if ($rubric->createdBy) · Creada por: {{ $rubric->createdBy->name }}@endif</p>
            @endif
        </div>
        @if ($rubric)
            <x-portal.button variant="secondary" size="md" x-on:click="rubric = true" class="max-sm:min-h-11">Ver rúbrica</x-portal.button>
        @endif
    </header>

    @if ($saved)
        <p role="status" class="rounded-[10px] border border-innov-green bg-innov-green-pale px-4 py-3 font-extrabold">Evaluación guardada.</p>
    @endif
    @error('submission')
        <p role="alert" class="rounded-[10px] border border-innov-red bg-innov-red-soft px-4 py-3 font-medium">{{ $message }} <button type="button" wire:click="edit" class="font-extrabold underline">Ver la entrega actual</button></p>
    @enderror

    <section class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4 sm:p-5">
        <h2 class="text-lg font-extrabold text-innov-purple">Lo que entregó</h2>
        <p class="font-extrabold break-words">{{ $project->title }} · {{ $evidence->description }}</p>
        <p class="flex flex-wrap items-center gap-2 text-sm font-medium">
            @if ($delivered)
                Entregó el {{ $delivered->locale('es')->translatedFormat('j \d\e F, g:i a') }}
            @endif
            @if ($late)
                <x-portal.status-chip tone="orange">Entregó tarde</x-portal.status-chip>
            @endif
        </p>
        @if ($submission->text_content)
            <p class="font-medium break-words whitespace-pre-line">{{ $submission->text_content }}</p>
        @endif
        @foreach ($submission->attachments as $attachment)
            <div class="min-w-0 rounded-[10px] border border-innov-line p-2 text-sm font-medium break-words">
                @if ($attachment->type === 'photo' && $attachment->isImage())
                    <x-portal.file-preview :url="route('submissions.attachments.show', $attachment)" :name="$attachment->original_filename ?? 'Foto'" kind="image">
                        <img src="{{ route('submissions.attachments.show', $attachment) }}" alt="{{ $attachment->original_filename }}" class="max-h-60 max-w-full rounded">
                    </x-portal.file-preview>
                @elseif ($attachment->type === 'link')
                    <x-youtube-embed :url="$attachment->url" />
                @else
                    <x-portal.file-preview :url="route('submissions.attachments.show', $attachment)" :name="$attachment->original_filename ?? 'Archivo'" :file="$attachment->file_path" class="inline-flex min-h-11 items-center gap-2 font-extrabold text-innov-purple hover:underline">
                        <x-portal.icon name="doc" class="size-4" /> {{ $attachment->original_filename ?? 'Archivo' }}
                    </x-portal.file-preview>
                @endif
            </div>
        @endforeach
    </section>

    @if ($rubric === null || $rubric->criteria->isEmpty())
        <section class="flex flex-col items-start gap-3 rounded-[10px] border border-innov-ink bg-white p-5">
            <x-portal.empty-state>Esta actividad no tiene rúbrica.</x-portal.empty-state>
            <x-portal.button size="md" :href="route('portal.projects.edit', $project)" class="max-sm:min-h-11">Editar el proyecto</x-portal.button>
        </section>
    @elseif ($editing)
        <form wire:submit="save" class="flex flex-col gap-5" novalidate>
            <h2 class="text-lg font-extrabold text-innov-purple">Elige el nivel que alcanzó en cada criterio</h2>
            <x-portal.rubric-table :criteria="$rubric->criteria" mode="choose" />
            @error('levels.*') <p class="text-sm font-medium text-innov-red" role="alert">Elige el nivel de cada criterio.</p> @enderror

            <div class="grid gap-5 md:grid-cols-2">
                <div class="flex flex-col gap-2 rounded-[10px] border border-innov-ink bg-white p-4">
                    <label for="observacion" class="text-lg font-extrabold text-innov-purple">Observación del docente</label>
                    <p class="text-sm text-innov-muted">Solo la ve el equipo del colegio.</p>
                    <textarea id="observacion" wire:model="observation" rows="4" maxlength="2000" placeholder="Escribe lo que observaste en su proceso" class="w-full rounded-[10px] border border-innov-muted px-3 py-2 text-base font-medium"></textarea>
                </div>
                <div class="flex flex-col gap-2 rounded-[10px] border border-innov-ink bg-white p-4">
                    <label for="retro" class="text-lg font-extrabold text-innov-purple">Retroalimentación</label>
                    <p class="text-sm text-innov-muted">La leen el estudiante y su familia.</p>
                    <textarea id="retro" wire:model="feedback" rows="4" maxlength="2000" placeholder="Escribe qué hizo bien y cómo puede seguir avanzando" class="w-full rounded-[10px] border border-innov-muted px-3 py-2 text-base font-medium"></textarea>
                    <x-evaluation-feedback-document :attachment="$evaluation?->attachment" />
                </div>
            </div>

            <fieldset class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4">
                <legend class="sr-only">Valoración general del proyecto</legend>
                <h2 class="text-lg font-extrabold text-innov-purple" aria-hidden="true">Valoración general del proyecto *</h2>
                <p class="text-sm font-medium">El estudiante y su familia verán este nivel.</p>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($looks as $key => $look)
                        <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-[10px] border-2 border-transparent px-3 py-2 text-sm font-extrabold {{ $look['soft'] }} has-checked:border-innov-ink has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-innov-purple">
                            <input type="radio" name="general" value="{{ $key }}" wire:model.live="overall" class="peer sr-only">
                            <x-portal.icon :name="$look['icon']" class="size-4 peer-checked:hidden" />
                            <span class="hidden peer-checked:inline-flex"><x-portal.icon name="check" class="size-4" /></span>
                            {{ $labels[$key] }}
                        </label>
                    @endforeach
                </div>
                @error('overall') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
            </fieldset>

            <div class="flex flex-wrap justify-end gap-3">
                @if ($evaluation && $submission->status !== 'submitted')
                    <x-portal.button variant="secondary" size="md" wire:click="cancel" class="max-sm:min-h-11">Cancelar</x-portal.button>
                @else
                    <x-portal.button variant="secondary" size="md" :href="route('portal.evaluate', ['rubrica' => $rubric->uuid, 'actividad' => $evidence->uuid])" class="max-sm:min-h-11">Cancelar</x-portal.button>
                @endif
                <x-portal.button type="submit" size="md" wire:loading.attr="disabled" wire:target="save" class="max-sm:min-h-11">Guardar evaluación</x-portal.button>
            </div>
        </form>
    @else
        <section class="flex min-w-0 flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4 sm:p-5">
            <h2 class="text-lg font-extrabold text-innov-purple">Evaluación</h2>
            <p class="flex flex-wrap items-center gap-2 font-extrabold">Valoración general: <x-portal.level-chip :level="$evaluation->consolidatedLevel()" /></p>
            <ul class="divide-y divide-innov-line">
                @foreach ($rubric->criteria as $criterion)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span class="min-w-0 font-medium break-words">{{ $criterion->name }}</span>
                        <x-portal.level-chip :level="$results[$criterion->id] ?? null" />
                    </li>
                @endforeach
            </ul>
            @if ($evaluation->observation)
                <div>
                    <h3 class="font-extrabold">Observación del docente <span class="text-sm font-medium text-innov-muted">(solo el equipo del colegio)</span></h3>
                    <p class="font-medium break-words whitespace-pre-line">{{ $evaluation->observation }}</p>
                </div>
            @endif
            @if ($evaluation->feedback)
                <div>
                    <h3 class="font-extrabold">Retroalimentación</h3>
                    <p class="font-medium break-words whitespace-pre-line">{{ $evaluation->feedback }}</p>
                </div>
            @endif
            <x-evaluation-feedback-document :attachment="$evaluation->attachment" />
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <x-portal.button variant="secondary" size="md" wire:click="edit" class="max-sm:min-h-11">Editar evaluación</x-portal.button>
            @if ($next)
                <x-portal.button size="md" :href="route('portal.evaluate.show', $next)" class="max-sm:min-h-11">Siguiente estudiante</x-portal.button>
            @else
                <p class="font-extrabold">Ya calificaste todas las entregas.</p>
            @endif
        </div>
    @endif

    @if ($rubric)
        <template x-if="rubric">
            <x-portal.modal :title="$rubric->name" close="rubric = false" max-width="max-w-[900px]">
                <x-portal.rubric-table :criteria="$rubric->criteria" />
            </x-portal.modal>
        </template>
    @endif
</div>
