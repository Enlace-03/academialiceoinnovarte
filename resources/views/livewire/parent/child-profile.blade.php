<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Perfil del estudiante</h1>

    @if (! $child)
        <x-portal.empty-state>No tienes estudiantes vinculados todavía.</x-portal.empty-state>
    @else
        <x-portal.child-selector :children="$children" :child="$child" />

        <section wire:key="perfil-{{ $child->id }}" class="flex flex-col items-center gap-6 rounded-[10px] border border-innov-ink bg-white p-7 md:flex-row md:items-start md:gap-9">
            <div class="flex flex-col items-center gap-3">
                <img src="{{ $child->hasPhoto() ? route('students.photo.show', $child).'?v='.$child->updated_at?->timestamp : asset('images/generic-student-avatar.svg') }}"
                    alt="Foto de {{ $child->name }}" class="size-40 rounded-full object-cover sm:size-60">
                @if ($canPhoto && ! $child->photo_upload_blocked)
                    <x-portal.button variant="secondary" size="md" wire:click="open" class="max-sm:min-h-11">Cambiar foto</x-portal.button>
                @elseif ($canPhoto)
                    <p class="max-w-60 text-center text-sm font-medium text-innov-muted">La subida de fotos está deshabilitada para este estudiante.</p>
                @else
                    <p class="max-w-60 text-center text-sm font-medium text-innov-muted">Cada estudiante cambia su foto desde su perfil.</p>
                @endif
            </div>

            <div class="flex w-full min-w-0 flex-1 flex-col gap-3">
                <h2 class="text-[28px] font-extrabold break-words">{{ $child->name }}</h2>
                @foreach (['Ciclo' => $child->schoolGrade?->cycle?->name, 'Grado' => $child->schoolGrade?->name] as $label => $value)
                    <div class="flex items-center justify-between gap-3 rounded-[10px] bg-innov-bg px-5 py-3 text-lg font-extrabold">
                        <span>{{ $label }}</span>
                        <x-portal.status-chip tone="lilac">{{ $value ?? 'Sin asignar' }}</x-portal.status-chip>
                    </div>
                @endforeach
                @if ($director)
                    <p class="font-extrabold text-innov-purple">Docente asignado: {{ $director }}</p>
                @endif
            </div>
        </section>

        @if ($guardian)
            <x-portal.card title="Acudiente responsable">
                <div>
                    <p class="text-lg font-extrabold">{{ $guardian['name'] }}</p>
                    <p class="text-base font-medium">{{ ucfirst((string) $guardian['relationship']) }}</p>
                </div>
            </x-portal.card>
        @endif

        @if ($dialog)
            <x-portal.photo-dialog :user="$child" title="Cambiar foto del estudiante" side
                preview="Así se verá la foto" drop="Arrastra aquí la foto" />
        @endif
    @endif
</div>
