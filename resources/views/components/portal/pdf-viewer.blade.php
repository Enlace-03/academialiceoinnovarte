{{-- $url: archivo del mismo sitio. El $slot son las acciones de la barra. --}}
@props(['url', 'name', 'compact' => false])
{{-- Los controles del visor van en wire:ignore; las acciones no, para que sigan al componente. --}}
<div {{ $attributes->class('overflow-hidden rounded-[10px] border border-innov-ink bg-white') }}>
    <div x-data="pdfViewer(@js($url), @js(asset('vendor/pdfjs/wasm').'/'))" x-ref="frame" class="flex flex-col bg-white">
        <div class="flex min-h-[59px] flex-wrap items-center gap-x-5 gap-y-2 px-4 py-2">
        <div wire:ignore class="flex min-w-0 flex-1 flex-wrap items-center gap-x-5 gap-y-2 max-sm:basis-full">
            @unless ($compact)
            <div class="flex min-w-0 flex-1 items-center gap-2 max-sm:basis-full">
                <x-portal.icon name="doc" class="size-5 text-innov-red" />
                <span class="truncate text-[17px] font-extrabold">{{ $name }}</span>
            </div>
            @endunless
            <span class="text-sm font-medium text-innov-muted" aria-live="polite" x-text="total ? `Página ${page} de ${total}` : ''"></span>
            <div class="flex items-center gap-1">
                <button type="button" x-on:click="setZoom(zoom - 25)" x-bind:disabled="zoom <= 50 || ! total" aria-label="Alejar" class="flex size-11 cursor-pointer items-center justify-center rounded-full disabled:opacity-40 sm:size-8"><x-portal.icon name="minus" class="size-3" /></button>
                <span class="w-14 text-center text-sm font-extrabold" x-text="zoom + ' %'">100 %</span>
                <button type="button" x-on:click="setZoom(zoom + 25)" x-bind:disabled="zoom >= 200 || ! total" aria-label="Acercar" class="flex size-11 cursor-pointer items-center justify-center rounded-full disabled:opacity-40 sm:size-8"><x-portal.icon name="plus" class="size-3" /></button>
            </div>
            <button type="button" x-show="document.fullscreenEnabled" x-cloak x-on:click="document.fullscreenElement ? document.exitFullscreen() : $refs.frame.requestFullscreen()"
                aria-label="Pantalla completa" class="flex size-11 cursor-pointer items-center justify-center rounded-full bg-innov-title sm:size-8">
                <img src="{{ asset('images/innovartec/video-pantalla-completa.svg') }}" alt="" class="h-4">
            </button>
        </div>
        @if ($slot->isNotEmpty())
            <div class="flex flex-wrap items-center justify-end gap-3 max-sm:w-full">{{ $slot }}</div>
        @endif
        </div>
        <div wire:ignore class="flex {{ $compact ? 'h-[calc(100vh-190px)]' : 'h-[75vh]' }} min-h-[320px] bg-[#e6e0ec]">
            <div x-ref="thumbs" class="hidden w-[150px] shrink-0 flex-col items-center gap-4 overflow-y-auto py-5 lg:flex"></div>
            <div class="relative min-w-0 flex-1">
                <div x-ref="pages" tabindex="0" aria-label="Páginas del documento" class="absolute inset-0 flex flex-col overflow-auto px-4 py-4 focus-visible:outline-2 focus-visible:outline-innov-purple"></div>
                <p x-show="loading" role="status" class="absolute inset-x-0 top-10 text-center text-base font-extrabold">Abriendo el documento…</p>
                <p x-show="failed" x-cloak role="alert" class="absolute inset-x-0 top-10 px-4 text-center text-base font-extrabold">No pudimos mostrar el PDF. Puedes descargarlo.</p>
            </div>
        </div>
    </div>
</div>
