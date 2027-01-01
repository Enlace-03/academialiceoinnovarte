@props(['label'])
<button type="button" {{ $attributes->class('inline-flex size-9 cursor-pointer items-center justify-center rounded-full border border-innov-red text-innov-red hover:bg-innov-red-soft max-sm:size-11') }} aria-label="{{ $label }}">
    <x-portal.icon name="trash" class="size-4" />
</button>
