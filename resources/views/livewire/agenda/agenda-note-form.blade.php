<div>
    @if ($open)
        @php
            $label = 'text-sm font-extrabold';
            $field = 'min-h-11 w-full rounded-[10px] border border-innov-muted bg-white px-3 py-2 text-sm font-medium focus:outline-2 focus:outline-innov-purple';
            $error = 'text-sm font-medium text-innov-red';
        @endphp
        @if ($sent ?? null)
            <x-portal.modal title="Tu nota fue enviada" icon="check" close="$wire.close()">
                <div class="rounded-[10px] border border-innov-ink px-4 py-3">
                    <p class="font-extrabold">{{ $sent->student->name }}</p>
                    <p class="font-medium">{{ $sent->schoolGrade?->name }} · {{ $types[$sent->type]['label'] }}</p>
                </div>
                <p class="rounded-[10px] border border-innov-green bg-innov-green-soft px-4 py-3 font-medium">
                    {{ $sent->student->guardians->where('is_active', true)->isEmpty() ? 'Le llegó una notificación al estudiante.' : 'Le llegó una notificación al estudiante y a su acudiente.' }}
                </p>
                <div class="flex flex-wrap justify-end gap-3">
                    <x-portal.button variant="secondary" size="md" wire:click="viewSent" class="max-sm:min-h-11">Ver nota</x-portal.button>
                    <x-portal.button size="md" wire:click="close" class="max-sm:min-h-11">Listo</x-portal.button>
                </div>
            </x-portal.modal>
        @elseif ($discarding)
            <x-portal.confirm title="¿Descartar la nota?" icon="agenda" subject="Lo que escribiste se pierde" kind="La nota no se ha enviado."
                message="Si sales ahora, tendrás que escribirla de nuevo." confirm="close" cancel="keepWriting" confirm-label="Descartar" cancel-label="Seguir escribiendo" />
        @else
            @php $call = $type === \App\Modules\Assessment\Support\AgendaNoteTypes::CALL; @endphp
            <x-portal.modal title="Nueva nota en la agenda" icon="agenda" close="$wire.askClose()" max-width="max-w-[700px]">
                <form wire:submit="send" class="flex flex-col gap-3">
                    @if ($grades->isEmpty())
                        <x-portal.empty-state>Rectoría todavía no te ha asignado grados.</x-portal.empty-state>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex flex-col gap-1 {{ $label }}">Grupo *
                            <select wire:model.live="grade" class="{{ $field }}">
                                <option value="">Selecciona el grupo</option>
                                @foreach ($grades as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="flex flex-col gap-1 {{ $label }}">Estudiante *
                            <select wire:model.live="student" class="{{ $field }}">
                                <option value="">Selecciona el estudiante</option>
                                @foreach ($people as $uuid => $name)
                                    <option value="{{ $uuid }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    @error('student') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    @if ($noGuardian)
                        <p class="rounded-[10px] border border-innov-orange bg-innov-orange-soft px-4 py-2 text-sm font-medium">Este estudiante no tiene acudiente registrado. La nota le llegará solo a él o ella.</p>
                    @endif

                    <fieldset>
                        <legend class="{{ $label }} mb-1">Tipo de nota *</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($types as $value => $option)
                                <x-portal.option-chip type="radio" wire:model.live="type" name="type" :value="$value">{{ $option['label'] }}</x-portal.option-chip>
                            @endforeach
                        </div>
                    </fieldset>

                    <label class="flex flex-col gap-1 {{ $label }}">{{ $call ? '¿Qué pasó? *' : 'Comentario *' }}
                        <textarea wire:model="content" rows="3" maxlength="2000" class="{{ $field }}" placeholder="{{ $call ? 'Cuenta qué pasó, cuándo y dónde' : 'Escribe qué observaste del estudiante' }}"></textarea>
                    </label>
                    @error('content') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    <label class="flex flex-col gap-1 {{ $label }}">{{ $call ? 'Compromisos y recomendaciones *' : 'Recomendaciones' }}
                        <textarea wire:model="recommendations" rows="2" maxlength="2000" class="{{ $field }}" placeholder="{{ $call ? 'Escribe qué se espera del estudiante y cómo puede ayudar su acudiente' : 'Escribe qué puede hacer en casa o en clase' }}"></textarea>
                    </label>
                    @error('recommendations') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror

                    <p class="{{ $label }}">Evidencia: foto, archivo o link</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-portal.upload-button id="agenda-archivos" model="uploads" accept=".jpg,.jpeg,.png,.webp,.pdf,.docx,.xlsx,.pptx" label="Subir foto o archivo" multiple />
                        <label class="flex flex-col gap-1">
                            <span class="sr-only">Link</span>
                            <input type="url" wire:model="link" maxlength="2000" placeholder="O pega un link" class="{{ $field }} !min-h-14">
                        </label>
                    </div>
                    @foreach ($uploads as $index => $file)
                        <p wire:key="f-{{ $index }}" class="flex items-center gap-2 text-sm font-medium">
                            <span class="min-w-0 truncate">{{ $file->getClientOriginalName() }}</span>
                            <button type="button" wire:click="discardUpload({{ $index }})" aria-label="Quitar {{ $file->getClientOriginalName() }}" class="text-xl leading-none text-innov-muted hover:text-innov-ink">&times;</button>
                        </p>
                    @endforeach
                    @foreach (['uploads', 'uploads.*', 'files', 'links', 'type'] as $key)
                        @error($key) <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                    @endforeach
                    <p class="text-sm font-medium text-innov-muted">No incluyas nombres ni fotos de otros estudiantes.</p>

                    <p class="rounded-[10px] border border-innov-purple bg-innov-purple-soft px-4 py-3 text-sm font-medium">
                        {{ $call ? 'El llamado de atención le llegará al estudiante y a su acudiente. El acudiente debe confirmar que lo leyó.' : 'La nota le llegará al estudiante y a su acudiente.' }}
                        Después de enviarla no se puede editar.
                    </p>
                    <div class="flex flex-wrap justify-end gap-3">
                        <x-portal.button variant="secondary" size="md" wire:click="askClose" class="max-sm:min-h-11">Cancelar</x-portal.button>
                        <x-portal.button type="submit" size="md" wire:loading.attr="disabled" wire:target="send, uploads" class="max-sm:min-h-11">{{ $call ? 'Enviar llamado de atención' : 'Enviar nota' }}</x-portal.button>
                    </div>
                </form>
            </x-portal.modal>
        @endif
    @endif
</div>
