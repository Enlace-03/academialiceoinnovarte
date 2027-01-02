{{-- Ventana. El padre controla si se muestra; $close es la expresión Alpine que la cierra. --}}
@props(['title', 'icon' => null, 'iconClass' => 'text-innov-purple', 'close', 'maxWidth' => 'max-w-[560px]', 'closable' => true, 'bare' => false])
<div {{ $attributes->class('fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#2c2c2c8c] p-4') }}
    @if ($closable) x-on:keydown.escape.window="{{ $close }}" x-on:click.self="{{ $close }}" @endif>
    <div role="dialog" aria-modal="true" aria-label="{{ $title }}" x-trap.noscroll="true"
        class="my-auto flex max-h-full w-full {{ $maxWidth }} flex-col {{ $bare ? 'gap-2 p-3' : 'gap-[18px] px-5 py-[22px] sm:px-7 sm:py-[26px]' }} overflow-y-auto rounded-[20px] bg-white text-left text-innov-ink shadow-[0_8px_24px_rgba(0,0,0,0.25)]">
        <div @class(['flex items-center gap-4', 'justify-between' => ! $bare, 'justify-end' => $bare])>
            @unless ($bare)
            <h2 class="flex min-w-0 items-center gap-2.5 text-2xl font-extrabold [overflow-wrap:anywhere]">
                @if ($icon)
                    <x-portal.icon :name="$icon" class="size-7 {{ $iconClass }}" />
                @endif
                {{ $title }}
            </h2>
            @endunless
            @if ($closable)
                <button type="button" x-on:click="{{ $close }}" aria-label="Cerrar" class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full text-2xl leading-none text-innov-muted hover:bg-innov-lilac hover:text-innov-ink">&times;</button>
            @endif
        </div>
        {{ $slot }}
    </div>
</div>
