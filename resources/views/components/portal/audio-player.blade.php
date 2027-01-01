{{-- $previous y $next son uuids o null. No se reproduce solo. --}}
@props(['src', 'title', 'performer' => null, 'previous' => null, 'next' => null])
@php
    $skip = 'flex size-11 items-center justify-center rounded-full text-innov-purple';
@endphp
<div {{ $attributes->class('flex flex-col items-center gap-4 rounded-[10px] border border-innov-ink bg-white p-5') }}
    x-data="{ playing: false, muted: false, time: 0, total: 0,
        clock(s) { s = Math.floor(s || 0); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0') } }">
    <audio x-ref="audio" src="{{ $src }}" preload="metadata"
        x-on:loadedmetadata="total = $el.duration" x-on:timeupdate="time = $el.currentTime"
        x-on:play="playing = true" x-on:pause="playing = false" x-on:ended="playing = false"></audio>

    <div class="flex size-[260px] max-w-full items-center justify-center rounded-[20px] bg-innov-green-soft text-innov-green-ink" aria-hidden="true">
        <x-portal.icon name="music" class="size-24" />
    </div>
    <div class="text-center">
        <p class="text-2xl font-extrabold break-words">{{ $title }}</p>
        @if ($performer)
            <p class="text-base font-medium">{{ $performer }}</p>
        @endif
    </div>

    <div class="flex w-full max-w-[560px] items-center gap-3 text-sm font-medium">
        <span x-text="clock(time)">0:00</span>
        <input type="range" min="0" step="1" x-bind:max="total || 0" x-bind:value="time"
            x-on:input="$refs.audio.currentTime = $el.value; time = +$el.value" aria-label="Avance de la canción"
            x-bind:aria-valuetext="clock(time) + ' de ' + clock(total)" class="min-h-11 min-w-0 flex-1 accent-innov-purple">
        <span x-text="clock(total)">0:00</span>
    </div>

    <div class="flex items-center gap-4">
        @if ($previous)
            <a href="{{ route('portal.library.show', $previous) }}" wire:navigate aria-label="Canción anterior" class="{{ $skip }}"><x-portal.icon name="prev" class="size-7" /></a>
        @else
            <span class="{{ $skip }} opacity-40" aria-hidden="true"><x-portal.icon name="prev" class="size-7" /></span>
        @endif
        <button type="button" x-on:click="playing ? $refs.audio.pause() : $refs.audio.play()" x-bind:aria-label="playing ? 'Pausar' : 'Reproducir'"
            class="flex size-[72px] cursor-pointer items-center justify-center rounded-full bg-innov-title focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-purple">
            <img src="{{ asset('images/innovartec/video-play.svg') }}" x-show="! playing" alt="" class="h-6">
            <img src="{{ asset('images/innovartec/video-pausa.svg') }}" x-show="playing" x-cloak alt="" class="h-6">
        </button>
        @if ($next)
            <a href="{{ route('portal.library.show', $next) }}" wire:navigate aria-label="Canción siguiente" class="{{ $skip }}"><x-portal.icon name="next" class="size-7" /></a>
        @else
            <span class="{{ $skip }} opacity-40" aria-hidden="true"><x-portal.icon name="next" class="size-7" /></span>
        @endif
        <button type="button" x-on:click="muted = ! muted; $refs.audio.muted = muted" x-bind:aria-label="muted ? 'Activar sonido' : 'Silenciar'" x-bind:aria-pressed="muted"
            class="flex size-11 cursor-pointer items-center justify-center rounded-full bg-innov-title aria-pressed:bg-innov-muted">
            <img src="{{ asset('images/innovartec/video-volumen.svg') }}" x-show="! muted" alt="" class="h-5">
            <img src="{{ asset('images/innovartec/video-silencio.svg') }}" x-show="muted" x-cloak alt="" class="h-5">
        </button>
    </div>
</div>
