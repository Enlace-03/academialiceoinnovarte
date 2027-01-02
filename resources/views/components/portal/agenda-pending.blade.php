{{-- Franja del escritorio: solo aparece si hay notas sin leer o sin confirmar. --}}
@props(['count'])
@if ($count > 0)
    <section {{ $attributes->class('flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-innov-purple bg-innov-purple-soft px-6 py-4') }}>
        <p class="flex items-center gap-2 text-lg font-extrabold">
            <x-portal.icon name="agenda" class="size-6 text-innov-purple" />
            {{ $count === 1 ? 'Tienes una nota pendiente en la agenda' : "Tienes {$count} notas pendientes en la agenda" }}
        </p>
        <x-portal.button size="md" :href="route('portal.agenda')" class="max-sm:min-h-11">Ver agenda</x-portal.button>
    </section>
@endif
