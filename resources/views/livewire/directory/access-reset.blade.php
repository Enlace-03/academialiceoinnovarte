<div>
    @if ($access !== null)
        <x-portal.access-window :accounts="[$access]" />
    @elseif ($open)
        <x-portal.modal title="Restablecer contraseña" close="$wire.close()">
            @if (count($targets) > 1)
                <fieldset class="flex flex-col gap-2">
                    <legend class="font-extrabold">¿De quién?</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($targets as $key => $target)
                            <x-portal.option-chip type="radio" name="who" value="{{ $key }}" wire:model="who">{{ $key === 'propia' ? 'Estudiante' : 'Acudiente' }}: {{ $target->name }}</x-portal.option-chip>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <p class="font-medium">Se creará una contraseña temporal y se cerrarán las sesiones abiertas. La actual dejará de servir.</p>
            <div class="flex flex-wrap justify-end gap-3">
                <x-portal.button variant="secondary" size="md" wire:click="close" class="max-sm:min-h-11">Cancelar</x-portal.button>
                <x-portal.button size="md" wire:click="confirm" wire:loading.attr="disabled" class="max-sm:min-h-11">Sí, restablecer</x-portal.button>
            </div>
        </x-portal.modal>
    @endif
</div>
