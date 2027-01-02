{{-- Zoom de 100 a 300 %; con zoom, la imagen se arrastra con la barra de desplazamiento o el ratón. --}}
@props(['src', 'alt', 'tall' => false])
<div {{ $attributes->class('flex flex-col gap-2 rounded-[10px] border border-innov-ink bg-white p-3') }}
    x-data="{ zoom: 100, drag: null, full: !! document.fullscreenEnabled }">
    <div class="flex flex-wrap items-center justify-end gap-2">
        <button type="button" x-on:click="zoom = Math.max(100, zoom - 25)" x-bind:disabled="zoom === 100" aria-label="Alejar" class="flex size-11 cursor-pointer items-center justify-center rounded-full border border-innov-muted disabled:opacity-40"><x-portal.icon name="minus" class="size-3" /></button>
        <span class="w-14 text-center text-sm font-extrabold" x-text="zoom + ' %'" aria-live="polite">100 %</span>
        <button type="button" x-on:click="zoom = Math.min(300, zoom + 25)" x-bind:disabled="zoom === 300" aria-label="Acercar" class="flex size-11 cursor-pointer items-center justify-center rounded-full border border-innov-muted disabled:opacity-40"><x-portal.icon name="plus" class="size-3" /></button>
        <button type="button" x-show="full" x-cloak x-on:click="document.fullscreenElement ? document.exitFullscreen() : $refs.stage.requestFullscreen()" aria-label="Pantalla completa" class="flex size-11 cursor-pointer items-center justify-center rounded-full bg-innov-title">
            <img src="{{ asset('images/innovartec/video-pantalla-completa.svg') }}" alt="" class="h-5">
        </button>
    </div>
    <div x-ref="stage" tabindex="0" aria-label="Imagen ampliable" class="flex {{ $tall ? 'h-[calc(100vh-240px)] min-h-[240px]' : 'h-[560px] max-h-[70vh]' }} overflow-auto rounded-[10px] bg-[#e6e0ec]"
        x-bind:class="zoom > 100 && 'cursor-grab'"
        x-on:pointerdown="if (zoom > 100 && $event.pointerType === 'mouse') drag = { x: $event.clientX + $el.scrollLeft, y: $event.clientY + $el.scrollTop }"
        x-on:pointermove="if (drag) { $event.preventDefault(); $el.scrollLeft = drag.x - $event.clientX; $el.scrollTop = drag.y - $event.clientY }"
        x-on:pointerup.window="drag = null">
        <img src="{{ $src }}" alt="{{ $alt }}" draggable="false" class="m-auto max-w-none object-contain" x-bind:style="`width: ${zoom}%; height: ${zoom}%`" style="width: 100%; height: 100%">
    </div>
</div>
