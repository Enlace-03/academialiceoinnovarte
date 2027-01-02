<div>
    @if ($open)
        @php $select = 'min-h-11 w-full rounded-[10px] border border-innov-muted bg-white px-3 text-sm font-medium'; @endphp
        <x-portal.modal :title="auth()->user()->hasRole('student') ? '¿A qué docente le quieres escribir?' : 'Nuevo chat'" close="$wire.close()">
            @if (count($kinds) > 1)
                <x-portal.filter-pills :filters="$kinds" :current="$kind" method="choose" />
            @endif

            @if ($kind === 'groups')
                <label class="sr-only" for="ciclo">Ciclo</label>
                <select id="ciclo" wire:model.live="cycle" class="{{ $select }}">
                    <option value="">Todos los ciclos</option>
                    @foreach ($cycles as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
                <ul class="max-h-72 overflow-y-auto">
                    @forelse ($rooms as $room)
                        <li><a href="{{ $room['url'] }}" wire:navigate class="flex min-h-11 items-center gap-3 border-b border-innov-line px-2 py-2 font-extrabold hover:bg-innov-lilac">
                            <x-portal.icon name="groups" class="size-5 text-innov-purple" /> {{ $room['name'] }}
                        </a></li>
                    @empty
                        <li><x-portal.empty-state>No tienes chats de grupo.</x-portal.empty-state></li>
                    @endforelse
                </ul>
            @else
                <div class="flex flex-col gap-2 sm:flex-row">
                    <x-portal.search-input model="search" label="Buscar por nombre" />
                    @if ($grades ?? null)
                        <label class="sr-only" for="grado">Grado</label>
                        <select id="grado" wire:model.live="grade" class="{{ $select }} sm:!w-48">
                            <option value="">Todos los grados</option>
                            @foreach ($grades as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if ($fields ?? null)
                        <label class="sr-only" for="campo">Campo de pensamiento</label>
                        <select id="campo" wire:model.live="field" class="{{ $select }} sm:!w-56">
                            <option value="">Todos los campos</option>
                            @foreach ($fields as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <form wire:submit="start" class="flex flex-col gap-3">
                    <fieldset class="max-h-60 overflow-y-auto">
                        <legend class="sr-only">Persona</legend>
                        @forelse ($people as $item)
                            <label wire:key="p-{{ $item['uuid'] }}" class="flex cursor-pointer items-center gap-3 border-b border-innov-line px-2 py-2 hover:bg-innov-lilac has-checked:bg-innov-lilac">
                                <input type="radio" wire:model="person" value="{{ $item['uuid'] }}" class="size-4 accent-innov-purple">
                                <x-portal.avatar :user="$item['model']" class="size-9" />
                                <span class="min-w-0">
                                    <span class="block truncate font-extrabold">{{ $item['model']->name }}</span>
                                    <span class="block truncate text-xs font-bold text-innov-muted">{{ $item['detail'] }}</span>
                                </span>
                            </label>
                        @empty
                            <x-portal.empty-state>
                                {{ auth()->user()->hasRole('teacher') && $search === '' && $grade === '' && $kind !== 'directors'
                                    ? 'Rectoría todavía no te ha asignado grados.' : 'No hay personas que coincidan.' }}
                            </x-portal.empty-state>
                        @endforelse
                    </fieldset>
                    <label class="sr-only" for="primer-mensaje">Mensaje</label>
                    <textarea id="primer-mensaje" wire:model="message" rows="3" maxlength="2000" placeholder="Escribe tu mensaje" class="w-full rounded-[10px] border border-innov-muted p-3 text-sm font-medium"></textarea>
                    @error('person') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
                    @error('message') <p class="text-sm font-medium text-innov-red" role="alert">{{ $message }}</p> @enderror
                    <div class="flex justify-end gap-3">
                        <x-portal.button variant="secondary" size="md" x-on:click="$wire.close()">Cancelar</x-portal.button>
                        <x-portal.button type="submit" size="md" wire:loading.attr="disabled" wire:target="start">Enviar</x-portal.button>
                    </div>
                </form>
            @endif
        </x-portal.modal>
    @endif
</div>
