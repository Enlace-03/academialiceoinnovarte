{{-- Caja para escribir. Usa las propiedades de ComposesReplies y llama send(). --}}
@props(['placeholder' => 'Escribe una respuesta', 'submit' => 'Responder', 'links' => true, 'uploads' => [], 'showLink' => false])
<form wire:submit="send" {{ $attributes->class('flex flex-col gap-2 border-t border-innov-line p-3') }}>
    @if ($showLink)
        <label class="sr-only" for="enlace">Enlace o video de YouTube</label>
        <input id="enlace" type="url" wire:model="link" placeholder="Pega un enlace o un video de YouTube" class="min-h-11 w-full rounded-[10px] border border-innov-muted px-3 text-sm font-medium">
    @endif
    @if ($uploads)
        <ul class="flex flex-wrap gap-2">
            @foreach ($uploads as $index => $file)
                <li class="flex items-center gap-1 rounded-[40px] bg-innov-lilac px-3 py-1 text-xs font-extrabold">
                    <span class="max-w-40 truncate">{{ $file->getClientOriginalName() }}</span>
                    <button type="button" wire:click="discardUpload({{ $index }})" aria-label="Quitar archivo" class="cursor-pointer text-base leading-none">&times;</button>
                </li>
            @endforeach
        </ul>
    @endif
    @foreach (['content', 'uploads', 'uploads.*', 'files', 'photos', 'links'] as $key)
        @error($key) <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
    @endforeach
    <div class="flex items-end gap-2">
        <label class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-innov-purple hover:bg-innov-lilac has-focus-visible:outline-2" title="Foto o archivo">
            <x-portal.icon name="image" class="size-5" /><span class="sr-only">Adjuntar foto o archivo</span>
            <input type="file" wire:model="uploads" multiple accept="image/jpeg,image/png,image/webp,.pdf,.docx,.xlsx,.pptx" class="sr-only">
        </label>
        @if ($links)
            <button type="button" wire:click="$toggle('showLink')" aria-label="Agregar enlace o video" class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-innov-purple hover:bg-innov-lilac">
                <x-portal.icon name="link" class="size-5" />
            </button>
        @endif
        <label class="sr-only" for="mensaje">{{ $placeholder }}</label>
        <textarea id="mensaje" wire:model="content" rows="1" maxlength="2000" placeholder="{{ $placeholder }}"
            x-data x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
            class="min-h-11 min-w-0 flex-1 resize-none rounded-[10px] border border-innov-muted px-3 py-2.5 text-sm font-medium"></textarea>
        <x-portal.button size="md" type="submit" wire:loading.attr="disabled" wire:target="send,uploads" class="shrink-0 max-sm:min-h-11">{{ $submit }}</x-portal.button>
    </div>
</form>
