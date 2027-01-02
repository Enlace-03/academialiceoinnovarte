<form wire:submit="save" class="flex flex-col gap-3" novalidate>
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
            <textarea id="{{ $id }}-mensaje" wire:model="message" rows="{{ $editing ? 4 : 1 }}" maxlength="2000" placeholder="Escribe el mensaje para los docentes" class="{{ $field }}"></textarea>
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
            <label class="text-sm font-medium" for="pub-portada">Imagen de portada (PNG, JPG o WebP)</label>
            <input id="pub-portada" type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="text-sm">
            @error('cover') <p class="{{ $error }}" role="alert">{{ $message }}</p> @enderror
            <label class="text-sm font-medium" for="pub-archivos">Subir foto o archivo (PDF, Word, Excel, PowerPoint)</label>
            <input id="pub-archivos" type="file" wire:model="files" multiple accept="image/jpeg,image/png,image/webp,.pdf,.docx,.xlsx,.pptx" class="text-sm">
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
