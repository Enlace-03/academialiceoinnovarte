{{--
    Abre un archivo en una ventana sobre la página, con su botón Descargar.
    Fotos, PDF y YouTube se ven ahí; cualquier otro archivo solo se descarga.
    $file (nombre o ruta) define el tipo por su extensión. El $slot es lo que se toca.
--}}
@props(['url', 'name', 'file' => null, 'kind' => null])
@php
    $kind ??= match (strtolower(pathinfo($file ?? $name, PATHINFO_EXTENSION))) {
        'pdf' => 'pdf',
        'jpg', 'jpeg', 'png', 'webp', 'gif' => 'image',
        default => 'file',
    };
@endphp
@if ($kind === 'file')
    <a href="{{ $url }}" download {{ $attributes }}>{{ $slot }}</a>
@else
    <div x-data="{ preview: false }" class="contents">
        <button type="button" x-on:click="preview = true" aria-haspopup="dialog" {{ $attributes->class('cursor-pointer text-left') }}>{{ $slot }}</button>
        <template x-if="preview">
            <x-portal.modal :title="$name" close="preview = false" max-width="max-w-[1280px]" bare>
                @if ($kind === 'pdf')
                    <x-portal.pdf-viewer :url="$url" :name="$name" class="shrink-0" compact>
                        <x-portal.button :href="$url" :navigate="false" download size="md" class="max-sm:min-h-11">Descargar</x-portal.button>
                    </x-portal.pdf-viewer>
                @else
                    @if ($kind === 'image')
                        <x-portal.image-viewer :src="$url" :alt="$name" class="shrink-0" tall />
                        <x-portal.button :href="$url" :navigate="false" download size="md" class="shrink-0 self-end max-sm:min-h-11">Descargar</x-portal.button>
                    @else
                        <x-youtube-embed :url="$url" class="shrink-0" />
                    @endif
                @endif
            </x-portal.modal>
        </template>
    </div>
@endif
