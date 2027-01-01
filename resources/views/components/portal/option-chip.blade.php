{{-- Casilla o radio con forma de píldora. El $slot es el texto. --}}
@props(['type' => 'checkbox', 'icon' => null])
<label class="group inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-[40px] border border-innov-muted px-3.5 py-1.5 text-base font-extrabold has-checked:border-innov-purple has-checked:bg-innov-lilac has-checked:text-innov-purple has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-innov-purple sm:min-h-0">
    <input type="{{ $type }}" {{ $attributes->class('sr-only') }}>
    @if ($icon)
        <x-portal.icon :name="$icon" class="size-4 text-innov-purple" />
    @else
        {{-- El envoltorio oculta: el ícono trae su propio `inline-block`, que le gana a `hidden`. --}}
        <span class="hidden group-has-checked:inline-flex"><x-portal.icon name="check" class="size-3.5" /></span>
    @endif
    {{ $slot }}
</label>
