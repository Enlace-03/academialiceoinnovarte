{{--
    Recurso o guía. Un enlace que no sea http(s) nunca llega al href (ver
    Resource::hasHttpUrl()). La guía abre su texto en una ventana.
--}}
@props(['type', 'name', 'meta', 'url' => null, 'text' => null, 'file' => null, 'kind' => null])
@php
    [$box, $icon, $tone, $action] = match ($type) {
        'video' => ['bg-innov-blue-soft', 'video', 'text-innov-blue', 'Ver video'],
        'enlace' => ['bg-innov-red-soft', 'link', 'text-innov-red', 'Abrir link'],
        'guide' => ['bg-innov-orange-soft', 'doc', 'text-innov-orange', 'Leer guía'],
        default => ['bg-innov-orange-soft', 'doc', 'text-innov-orange', 'Abrir'],
    };
@endphp
<div x-data="{ open: false }" {{ $attributes->class('flex min-w-0 flex-col gap-2 rounded-[10px] border border-innov-ink bg-white p-3.5') }}>
    <div class="flex h-[90px] items-center justify-center rounded-lg {{ $box }}">
        <x-portal.icon :name="$icon" class="size-[38px] {{ $tone }}" />
    </div>
    <p class="text-base font-extrabold break-words">{{ $name }}</p>
    <p class="text-sm font-medium text-innov-muted">{{ $meta }}</p>

    @if ($type === 'guide')
        <x-portal.button variant="secondary" class="mt-auto max-sm:min-h-11" x-on:click="open = true" aria-haspopup="dialog">{{ $action }}</x-portal.button>
        <template x-if="open">
            <x-portal.modal :title="$name" close="open = false">
                <p class="text-base font-medium whitespace-pre-line">{{ $text ?: 'Esta guía no tiene texto.' }}</p>
                <x-portal.button size="md" class="self-end" x-on:click="open = false">Listo</x-portal.button>
            </x-portal.modal>
        </template>
    @elseif ($url && ($file || $kind === 'youtube'))
        @php
            $previews = $kind === 'youtube' || preg_match('/\.(pdf|jpe?g|png|webp|gif)$/i', (string) $file);
        @endphp
        <x-portal.file-preview :url="$url" :name="$name" :file="$file" :kind="$kind"
            class="mt-auto inline-flex w-fit items-center justify-center rounded-[40px] border border-innov-title px-3.5 py-1.5 text-center text-xs font-extrabold text-innov-title hover:bg-innov-bg max-sm:min-h-11">
            {{ $previews ? ($kind === 'youtube' ? 'Ver video' : 'Ver') : 'Descargar' }}
        </x-portal.file-preview>
    @elseif ($url)
        <x-portal.button :href="$url" :navigate="false" variant="secondary" class="mt-auto max-sm:min-h-11" target="_blank" rel="noopener noreferrer" aria-label="{{ $action }}: {{ $name }}">{{ $action }}</x-portal.button>
    @endif
</div>
