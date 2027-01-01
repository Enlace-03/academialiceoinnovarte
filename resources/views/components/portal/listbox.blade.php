{{-- Filtro desplegable accesible. $options: [valor => texto]; '' es "Todos". Llama a filter($name, valor). --}}
@props(['name', 'label', 'value', 'options'])
<div {{ $attributes->class('relative min-w-0') }} x-data="{ open: false,
        move(step) { const o = [...this.$refs.list.querySelectorAll('[role=option]')]; const i = o.indexOf(document.activeElement); o[(i + step + o.length) % o.length].focus() },
        show() { this.open = true; this.$nextTick(() => (this.$refs.list.querySelector('[aria-selected=true]') ?? this.$refs.list.querySelector('[role=option]')).focus()) },
        close() { this.open = false; this.$refs.button.focus() } }"
    x-on:click.outside="open = false" x-on:keydown.escape="if (open) close()">
    <button type="button" x-ref="button" x-on:click="open ? open = false : show()" x-on:keydown.arrow-down.prevent="show()" aria-haspopup="listbox" x-bind:aria-expanded="open"
        class="flex min-h-[69px] w-full cursor-pointer items-center justify-between gap-2 rounded-[10px] bg-innov-purple-soft px-5 py-2 text-left focus-visible:outline-2 focus-visible:outline-innov-purple">
        <span class="min-w-0">
            <span class="block text-xl font-extrabold text-innov-purple">{{ $label }}</span>
            <span class="block truncate text-base font-medium">{{ $options[$value] ?? $options[''] }}</span>
        </span>
        <x-portal.icon name="arrow" class="size-4 text-innov-purple" />
    </button>
    <ul x-ref="list" x-show="open" x-cloak role="listbox" aria-label="{{ $label }}"
        x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)"
        class="absolute z-30 mt-1 w-full rounded-[10px] border border-innov-purple bg-white p-1 shadow-lg">
        @foreach ($options as $key => $text)
            <li role="option" tabindex="-1" aria-selected="{{ (string) $value === (string) $key ? 'true' : 'false' }}"
                x-on:click="$wire.filter('{{ $name }}', '{{ $key }}'); close()"
                x-on:keydown.enter.prevent="$el.click()" x-on:keydown.space.prevent="$el.click()"
                class="flex min-h-11 cursor-pointer items-center rounded-lg px-3 py-1 text-base font-medium hover:bg-innov-lilac focus:bg-innov-lilac focus:outline-none aria-selected:font-extrabold aria-selected:text-innov-purple">{{ $text }}</li>
        @endforeach
    </ul>
</div>
