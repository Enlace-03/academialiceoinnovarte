<form wire:submit="save" class="flex flex-col gap-3" novalidate>
    <fieldset class="flex flex-col gap-2">
        <legend class="{{ $label }} mb-1">¿Para quién? *</legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($audiences as $value => $name)
                <label class="inline-flex min-h-11 cursor-pointer items-center rounded-[40px] border border-innov-muted bg-white px-3 text-sm font-medium has-checked:border-innov-purple has-checked:bg-innov-purple has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-innov-purple sm:min-h-8">
                    <input type="radio" name="{{ $id }}-para" value="{{ $value }}" wire:model.live="audience" class="sr-only"> {{ $name }}
                </label>
            @endforeach
        </div>
        @error('audience') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror

        @if ($audience === 'some_teachers' || $audience === 'student_families')
            <input type="search" wire:model.live.debounce.300ms="personSearch" aria-label="Buscar por nombre"
                placeholder="{{ $audience === 'some_teachers' ? 'Buscar docente' : 'Buscar estudiante' }}" class="{{ $field }}">
            <div class="flex flex-wrap gap-2">
                @forelse ($people as $person)
                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-[10px] border border-innov-muted bg-white px-3 text-sm font-medium sm:min-h-9" wire:key="{{ $audience }}-{{ $person->id }}">
                        <input type="checkbox" value="{{ $person->id }}" wire:model.live="{{ $audience === 'some_teachers' ? 'teacherIds' : 'studentIds' }}" class="size-4 accent-innov-purple">
                        {{ $person->name }}@if ($audience === 'student_families' && $person->schoolGrade) · {{ $person->schoolGrade->name }}@endif
                    </label>
                @empty
                    <p class="text-sm font-medium">Nadie coincide con la búsqueda.</p>
                @endforelse
            </div>
        @elseif ($audience === 'grade_families')
            <x-portal.grade-picker :cycles="$cycles" :selected="$gradeIds" />
        @endif
        @foreach (['teacher_ids', 'student_ids', 'grade_ids'] as $key)
            @error($key) <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        @endforeach
        @if ($familyEmails !== null)
            <p class="text-sm font-extrabold text-innov-title" role="status">Se enviará correo a {{ $familyEmails }} {{ $familyEmails === 1 ? 'acudiente' : 'acudientes' }}.</p>
        @endif
    </fieldset>

    <div class="grid gap-3 md:grid-cols-{{ $meeting ? '3' : '2' }}">
        <div class="flex flex-col gap-1">
            <label for="{{ $id }}-titulo" class="{{ $label }}">Título *</label>
            <input id="{{ $id }}-titulo" type="text" wire:model="title" maxlength="150" placeholder="Escribe el título" class="{{ $field }}">
            @error('title') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>
        @if ($meeting)
            <fieldset class="flex flex-col gap-1">
                <legend class="{{ $label }} mb-1">Fecha y hora *</legend>
                <div class="flex gap-2">
                    <input type="date" aria-label="Fecha de la reunión" wire:model="meetingDate" min="{{ $today }}" class="{{ $field }} min-w-0">
                    <input type="time" aria-label="Hora de la reunión" wire:model="meetingTime" class="{{ $field }} !w-28 shrink-0">
                </div>
                @error('meeting_date') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                @error('meeting_time') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </fieldset>
            <div class="flex flex-col gap-1">
                @if ($type === 'reunion_virtual')
                    <label for="{{ $id }}-enlace" class="{{ $label }}">Enlace de la reunión *</label>
                    <input id="{{ $id }}-enlace" type="url" wire:model="meetingUrl" placeholder="Pega el enlace" class="{{ $field }}">
                    @error('meeting_url') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                @else
                    <label for="{{ $id }}-lugar" class="{{ $label }}">Lugar *</label>
                    <input id="{{ $id }}-lugar" type="text" wire:model="place" maxlength="191" placeholder="Dónde será" class="{{ $field }}">
                    @error('place') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
                @endif
            </div>
        @else
            <div class="flex flex-col gap-1">
                <label for="{{ $id }}-cierre" class="{{ $label }}">Pueden participar hasta *</label>
                <input id="{{ $id }}-cierre" type="date" wire:model="closesOn" min="{{ $today }}" class="{{ $field }}">
                @error('closes_on') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
        @endif
    </div>

    <div class="flex flex-col gap-3 md:flex-row md:items-end">
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <label for="{{ $id }}-mensaje" class="{{ $label }}">Mensaje *</label>
            <textarea id="{{ $id }}-mensaje" wire:model="message" rows="{{ $editing ? 4 : 1 }}" maxlength="2000" placeholder="Escribe el mensaje" class="{{ $field }}"></textarea>
            @error('message') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
        </div>
        @if ($meeting)
            <div class="flex flex-col gap-1 md:w-[200px]">
                <label for="{{ $id }}-cierre" class="{{ $label }}">Pueden participar hasta</label>
                <input id="{{ $id }}-cierre" type="date" wire:model="closesOn" min="{{ $today }}" class="{{ $field }}">
                @error('closes_on') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            </div>
        @endif
        @unless ($editing)
            <x-portal.button size="md" type="submit" wire:loading.attr="disabled" wire:target="save" class="shrink-0 max-sm:min-h-11">Publicar</x-portal.button>
        @endunless
    </div>

    @if ($editing)
        <div class="flex flex-col gap-2">
            <span class="{{ $label }}">Portada, foto, archivo o link</span>
            <div class="grid gap-2 sm:grid-cols-2">
                <x-portal.upload-button id="pub-portada" model="cover" accept="image/jpeg,image/png,image/webp" label="Subir portada" hint="PNG, JPG o WebP" :files="$cover" />
                <x-portal.upload-button id="pub-archivos" model="files" accept="image/jpeg,image/png,image/webp,.pdf,.docx,.xlsx,.pptx" label="Subir foto o archivo" hint="PDF, Word, Excel o PowerPoint" multiple :files="$files" />
            </div>
            @error('cover') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            @error('files') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            <input type="url" aria-label="Link" wire:model="link" placeholder="O pega un link" class="{{ $field }}">
            @error('links') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            <p wire:loading wire:target="cover,files" class="text-sm font-medium text-innov-muted" role="status">Subiendo…</p>
            @foreach ($attachments as $attachment)
                <label class="flex min-h-11 items-center gap-2 text-sm font-medium sm:min-h-0" wire:key="adj-{{ $attachment->uuid }}">
                    <input type="checkbox" value="{{ $attachment->id }}" wire:model="removeIds" class="size-4 accent-innov-purple">
                    Quitar {{ $attachment->type === 'cover' ? 'la portada' : $attachment->label() }}
                </label>
            @endforeach
        </div>
        <div class="flex flex-wrap justify-end gap-3">
            <x-portal.button variant="secondary" size="md" x-on:click="$wire.$parent.closeForm()" class="max-sm:min-h-11">Cancelar</x-portal.button>
            <x-portal.button size="md" type="submit" wire:loading.attr="disabled" class="max-sm:min-h-11">Guardar cambios</x-portal.button>
        </div>
    @endif
</form>
