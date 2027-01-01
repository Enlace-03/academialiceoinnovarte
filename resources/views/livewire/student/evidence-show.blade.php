@php
    $status = $evidenceState['status'];
    [$tone, $label] = match ($status) {
        'borrador' => ['lilac', 'Borrador'],
        'devuelta' => ['orange', 'Devuelta'],
        'entregada' => ['green', 'Entregada'],
        'evaluada' => ['green', 'Calificada'],
        default => ['orange', 'Sin entregar'],
    };
    $names = array_map(fn ($f) => mb_strtolower(\App\Modules\Project\Models\ExpectedEvidence::FORMATS[$f]), $formats);
    $last = array_pop($names);
    $asked = $evidence->type === 'participacion_foro'
        ? 'Tu docente pidió participar en el foro.'
        : 'Puedes entregar: '.($names === [] ? $last : implode(', ', $names).' o '.$last).'.';
    $canWrite = in_array('texto', $formats, true);
    // Con el proyecto cerrado solo se consulta.
    $cannotDeliver = $closed && in_array($evidenceState['status'], ['pendiente', 'borrador', 'devuelta'], true);
    $when = $dueDate ? 'Entrega: '.$dueDate->locale('es')->translatedFormat('j \d\e F').'.' : null;
    $pill = 'inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-[30px] border border-innov-purple px-4 py-2 text-base font-extrabold text-innov-purple hover:bg-innov-bg focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-innov-purple';
@endphp

<section class="flex flex-col gap-3.5 rounded-[10px] border border-innov-ink bg-white p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-xl font-extrabold text-innov-purple">Tu entrega</h2>
        <div class="flex flex-wrap items-center gap-2">
            <x-portal.status-chip :tone="$tone">{{ $label }}</x-portal.status-chip>
            @if ($status === 'evaluada' && $evidenceState['level'])
                <x-portal.level-chip :level="$evidenceState['level']" />
            @endif
        </div>
    </div>

    <div class="rounded-[10px] bg-innov-bg px-4 py-3">
        <p class="text-lg font-extrabold break-words">{{ $evidence->description }}</p>
        <p class="text-base font-medium">{{ trim($when.' '.$asked) }}</p>
    </div>

    @if ($status === 'devuelta' || $status === 'evaluada')
        <div class="flex flex-col gap-1">
            @if ($evidenceState['feedback'])
                <p class="text-base font-medium break-words">"{{ $evidenceState['feedback'] }}"</p>
            @endif
            <x-evaluation-feedback-document :attachment="$evidenceState['feedback_attachment'] ?? null" />
        </div>
    @endif

    @error('submission') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror

    @if ($cannotDeliver)
        <p class="rounded-[10px] border border-innov-orange bg-innov-orange-soft px-4 py-3 text-base font-medium">Este proyecto cerró el {{ $project->closes_on->locale('es')->translatedFormat('j \d\e F') }}. Ya no recibe entregas.</p>
    @endif

    @if ($editing && ! $closed)
        {{-- Los archivos se suman a los ya elegidos (append), no los reemplazan. --}}
        <div class="flex flex-col gap-3.5"
            x-data="{
                uploading: false, progress: 0, failed: false,
                add(property, input) {
                    const files = Array.from(input.files);
                    if (! files.length) return;
                    this.uploading = true; this.failed = false; this.progress = 0;
                    $wire.uploadMultiple(property, files,
                        () => { this.uploading = false },
                        () => { this.uploading = false; this.failed = true },
                        (event) => { this.progress = event.detail.progress },
                        () => { this.uploading = false },
                        true);
                    input.value = '';
                },
            }">
            @if ($canWrite)
            <label for="respuesta-{{ $evidence->id }}" class="sr-only">Tu respuesta</label>
            <textarea id="respuesta-{{ $evidence->id }}" wire:model="textContent" maxlength="2000" placeholder="Escribe aquí tu respuesta"
                class="min-h-[120px] w-full rounded-[10px] border border-innov-ink px-3.5 py-2.5 text-base font-medium"></textarea>
            @endif
            @error('textContent') <p class="text-sm font-medium text-innov-red">{{ $message }}</p> @enderror

            <div class="flex flex-wrap gap-2.5">
                @if (in_array('archivo', $formats, true))
                <label class="{{ $pill }}">
                    <x-portal.icon name="doc" class="size-[18px]" /> Archivo
                    <input type="file" multiple accept=".pdf,.docx,.xlsx,.pptx" class="sr-only" x-on:change="add('newDocuments', $el)" x-bind:disabled="uploading">
                </label>
                @endif
                @if (in_array('foto', $formats, true))
                <label class="{{ $pill }}">
                    <x-portal.icon name="image" class="size-[18px]" /> Foto
                    <input type="file" multiple accept="image/*" class="sr-only" x-on:change="add('newPhotos', $el)" x-bind:disabled="uploading">
                </label>
                @endif
                @if (in_array('video', $formats, true))
                <button type="button" class="{{ $pill }}" wire:click="openLinkField('video')" aria-expanded="{{ $linkKind === 'video' ? 'true' : 'false' }}">
                    <x-portal.icon name="video" class="size-[18px]" /> Video
                </button>
                @endif
                @if (in_array('link', $formats, true))
                <button type="button" class="{{ $pill }}" wire:click="openLinkField('link')" aria-expanded="{{ $linkKind === 'link' ? 'true' : 'false' }}">
                    <x-portal.icon name="link" class="size-[18px]" /> Link
                </button>
                @endif
            </div>

            <p x-show="uploading" x-cloak class="text-sm font-medium" role="status">Subiendo… <span x-text="progress + ' %'"></span></p>
            <p x-show="failed" x-cloak class="text-sm font-medium text-innov-red" role="alert">No se pudo subir el archivo. Revisa su tamaño e inténtalo de nuevo.</p>

            @if ($linkKind !== '')
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label for="enlace-{{ $evidence->id }}" class="sr-only">{{ $linkKind === 'video' ? 'Enlace de YouTube' : 'Enlace' }}</label>
                    <input id="enlace-{{ $evidence->id }}" type="url" wire:model="linkInput" wire:keydown.enter.prevent="addLink"
                        placeholder="{{ $linkKind === 'video' ? 'Pega el enlace de YouTube' : 'https://...' }}"
                        class="min-w-0 flex-1 rounded-[10px] border border-innov-muted px-3.5 py-2 text-base font-medium">
                    <x-portal.button variant="secondary" size="md" wire:click="addLink" class="max-sm:min-h-11">Agregar</x-portal.button>
                </div>
            @endif
            @error('linkInput') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror

            @if ($rows !== [])
                <div class="flex flex-col gap-2">
                    <h3 class="text-base font-extrabold">Lo que vas a entregar</h3>
                    @foreach ($rows as $row)
                        <div class="flex items-center gap-3 rounded-[10px] border border-innov-line px-3.5 py-2.5">
                            <x-portal.icon :name="['Foto' => 'image', 'Video' => 'video', 'Link' => 'link'][$row['type']] ?? 'doc'" class="size-[26px] text-innov-purple" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-base font-medium">{{ $row['name'] }}</p>
                                <p class="text-sm font-medium text-innov-muted">{{ $row['type'] }}</p>
                            </div>
                            @if ($row['view'])
                                <a href="{{ $row['view'] }}" target="_blank" rel="noopener noreferrer" class="text-sm font-extrabold text-innov-purple hover:underline">Ver</a>
                            @endif
                            <button type="button" wire:click="{{ $row['remove'] }}" aria-label="Quitar {{ $row['name'] }}" class="flex size-11 shrink-0 cursor-pointer items-center justify-center text-innov-red">
                                <x-portal.icon name="trash" class="size-5" />
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            @foreach (['newPhotos.*', 'newDocuments.*', 'newLinks.*.url', 'attachments'] as $key)
                @error($key) <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
            @endforeach

            @if ($draftSaved)
                <p class="text-sm font-medium" role="status">Borrador guardado. Tu docente todavía no lo ve.</p>
            @endif

            <div class="flex flex-col gap-2.5 sm:flex-row sm:justify-end">
                @if ($status !== 'devuelta')
                    <x-portal.button variant="secondary" size="md" wire:click="saveDraft" wire:loading.attr="disabled" x-bind:disabled="uploading" class="max-sm:min-h-11 max-sm:w-full">Guardar borrador</x-portal.button>
                @endif
                <x-portal.button size="md" wire:click="askToSubmit" wire:loading.attr="disabled" x-bind:disabled="uploading" class="gap-2 max-sm:min-h-11 max-sm:w-full">
                    <x-portal.icon name="send" class="size-4" /> Entregar
                </x-portal.button>
            </div>
        </div>
    @elseif ($submission)
        <div class="flex flex-col gap-2">
            @if ($submission->text_content)
                <p class="text-base font-medium whitespace-pre-line break-words">{{ $submission->text_content }}</p>
            @endif

            @foreach ($submission->attachments as $attachment)
                <div class="rounded-[10px] border border-innov-line px-3.5 py-2.5">
                    @if ($attachment->type === 'link')
                        <x-youtube-embed :url="$attachment->url" />
                    @else
                        <x-portal.file-preview :url="route('submissions.attachments.show', $attachment)" :name="$attachment->original_filename ?? 'Archivo'" :file="$attachment->file_path" class="flex w-full items-center gap-3 text-base font-medium hover:underline">
                            @if ($attachment->type === 'photo' && $attachment->isImage())
                                <img src="{{ route('submissions.attachments.show', $attachment) }}" alt="{{ $attachment->original_filename }}" class="max-h-40 rounded">
                            @else
                                <x-portal.icon name="doc" class="size-[26px] text-innov-purple" />
                                <span class="min-w-0 truncate">{{ $attachment->original_filename ?? 'Archivo' }}</span>
                            @endif
                        </x-portal.file-preview>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($status === 'devuelta' && ! $closed)
            <x-portal.button size="md" wire:click="startResubmission" class="self-end max-sm:min-h-11 max-sm:w-full">Corregir entrega</x-portal.button>
        @elseif ($canWithdraw)
            <x-portal.button variant="secondary" size="md" wire:click="withdraw" class="self-end max-sm:min-h-11 max-sm:w-full"
                wire:confirm="¿Anular la entrega? Vuelve a ser un borrador y tu docente deja de verla.">Anular entrega</x-portal.button>
        @endif
    @endif

    @if ($evidence->rubric)
        <details @if ($status === 'evaluada') open @endif>
            <summary class="cursor-pointer text-base font-extrabold">Cómo se evalúa: {{ $evidence->rubric->name }}</summary>
            <div class="mt-2">
                <x-rubric-criteria-table :criteria="$evidence->rubric->criteria" :results-by-criterion="$resultsByCriterion" />
            </div>
        </details>
    @endif

    @if ($confirming)
        <x-portal.modal title="¿Entregar esta actividad?" icon="send" close="$wire.set('confirming', false)">
            <div class="rounded-[10px] bg-innov-bg px-4 py-3">
                <p class="text-lg font-extrabold break-words">{{ $evidence->description }}</p>
                <p class="text-base font-medium">{{ $formSummary }}</p>
            </div>
            <p class="rounded-[10px] border border-innov-purple bg-innov-purple-soft px-5 py-3 text-base font-medium">
                Tu docente recibirá lo que agregaste.
                @if (! $dueDate || ! $dueDate->lt(today()))
                    Puedes anular la entrega mientras no se haya calificado y no haya pasado la fecha.
                @endif
            </p>
            <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <x-portal.button variant="secondary" size="md" wire:click="$set('confirming', false)" class="max-sm:min-h-11 max-sm:w-full">Cancelar</x-portal.button>
                <x-portal.button size="md" wire:click="submit" wire:loading.attr="disabled" wire:target="submit" class="max-sm:min-h-11 max-sm:w-full">Sí, entregar</x-portal.button>
            </div>
        </x-portal.modal>
    @endif

    @if ($justDelivered)
        <x-portal.modal title="Actividad entregada" icon="check" icon-class="text-innov-green" close="$wire.closeDelivered()">
            <div class="rounded-[10px] bg-innov-bg px-4 py-3">
                <p class="text-lg font-extrabold break-words">{{ $evidence->description }}</p>
                <p class="text-base font-medium">{{ $deliveredSummary }}</p>
            </div>
            <p class="rounded-[10px] border border-innov-green bg-innov-green-soft px-5 py-3 text-base font-medium">
                Quedó como entregada en tu calendario. Tu docente ya la puede revisar.
            </p>
            <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                @if ($canWithdraw)
                    <x-portal.button variant="secondary" size="md" wire:click="withdraw" class="max-sm:min-h-11 max-sm:w-full">Anular entrega</x-portal.button>
                @endif
                <x-portal.button size="md" wire:click="closeDelivered" class="max-sm:min-h-11 max-sm:w-full">Listo</x-portal.button>
            </div>
        </x-portal.modal>
    @endif
</section>
