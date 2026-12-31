{{--
    Reproductor con la barra del diseño (Figma "Controles de video" 176:46).
    $src puede ser null: entonces solo se muestra la portada. Alpine lo trae
    @livewireScripts del layout guest.
--}}
@props(['src' => null, 'poster', 'label' => 'Video'])

@php
    $img = fn (string $file) => asset('images/innovartec/'.$file);
    $button = 'shrink-0 cursor-pointer rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
@endphp

<div {{ $attributes->class('relative aspect-[1280/709] w-full overflow-hidden rounded-[20px] bg-black lg:rounded-[49px]') }}
    @if ($src)
        x-data="{
            playing: false, muted: false, time: 0, duration: 0,
            toggle() { const v = this.$refs.video; v.paused ? v.play().catch(() => {}) : v.pause() },
            mute() { this.$refs.video.muted = ! this.$refs.video.muted },
            seek(percent) { if (this.duration) this.$refs.video.currentTime = percent / 100 * this.duration },
            progress() { return this.duration ? this.time / this.duration * 100 : 0 },
            clock() { const s = Math.floor(this.time); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0') },
            fullscreen() {
                if (document.fullscreenElement) return document.exitFullscreen()
                if (this.$root.requestFullscreen) return this.$root.requestFullscreen().catch(() => {})
                this.$refs.video.webkitEnterFullscreen?.()
            },
        }"
    @endif
>
    @if (! $src)
        <img src="{{ $poster }}" alt="{{ $label }}" class="size-full object-cover">
    @else
        <video x-ref="video" src="{{ $src }}" poster="{{ $poster }}" preload="none" playsinline aria-label="{{ $label }}"
            class="size-full cursor-pointer object-contain"
            x-on:click="toggle()"
            x-on:play="playing = true" x-on:pause="playing = false" x-on:ended="playing = false"
            x-on:volumechange="muted = $el.muted"
            x-on:timeupdate="time = $el.currentTime"
            x-on:loadedmetadata="duration = $el.duration"></video>

        <button type="button" x-show="! playing" x-on:click="toggle()" aria-label="Reproducir video" class="absolute left-1/2 top-1/2 size-14 -translate-x-1/2 -translate-y-1/2 cursor-pointer rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:size-[112px]">
            <img src="{{ $img('video-play-grande.svg') }}" alt="" class="absolute inset-0 !size-full">
            <img src="{{ $img('video-triangulo.svg') }}" alt="" class="absolute left-[29.5%] top-[28.5%] !size-[43%]">
        </button>

        <div class="absolute inset-x-3 bottom-2 flex items-center gap-2.5 rounded-[40px] bg-[#2c2c2ccc] px-3 py-1.5 sm:bottom-5 sm:gap-[18px] sm:px-6 sm:py-3 lg:inset-x-10 lg:bottom-8">
            <button type="button" x-on:click="toggle()" x-bind:aria-label="playing ? 'Pausar' : 'Reproducir'" aria-label="Reproducir" class="{{ $button }}">
                <img src="{{ $img('video-play.svg') }}" x-bind:src="playing ? '{{ $img('video-pausa.svg') }}' : '{{ $img('video-play.svg') }}'" alt="" class="size-5 sm:size-6">
            </button>

            <input type="range" min="0" max="100" step="0.1" aria-label="Progreso del video" class="innov-range min-w-0 flex-1"
                x-bind:value="progress()"
                x-bind:aria-valuetext="clock()"
                x-bind:style="'--progress: ' + progress() + '%'"
                x-on:input="seek($el.value)">

            <span class="text-sm font-bold text-white tabular-nums sm:text-base" x-text="clock()">0:00</span>

            <button type="button" x-on:click="mute()" x-bind:aria-label="muted ? 'Activar sonido' : 'Silenciar'" aria-label="Silenciar" class="{{ $button }}">
                <img src="{{ $img('video-volumen.svg') }}" x-bind:src="muted ? '{{ $img('video-silencio.svg') }}' : '{{ $img('video-volumen.svg') }}'" alt="" class="size-5 sm:size-6">
            </button>

            <button type="button" x-on:click="fullscreen()" aria-label="Pantalla completa" class="{{ $button }}">
                <img src="{{ $img('video-pantalla-completa.svg') }}" alt="" class="size-5 sm:size-6">
            </button>
        </div>
    @endif
</div>
