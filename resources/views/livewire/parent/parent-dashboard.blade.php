<div class="flex flex-col gap-5">
    <h1 class="text-xl font-extrabold">Escritorio</h1>

    @if (config('innovartec.desktop_videos.parent.src'))
        <x-innovartec-video :src="asset(config('innovartec.desktop_videos.parent.src'))"
            :poster="asset(config('innovartec.desktop_videos.parent.poster'))" label="Video para familias" />
    @endif

    <x-portal.message-banner role="parent" />

    @if (! $child)
        <x-portal.empty-state>No tienes estudiantes vinculados todavía.</x-portal.empty-state>
    @else
        @if ($children->count() > 1)
            <label class="flex flex-wrap items-center gap-3 font-extrabold">
                Estudiante
                <select wire:model.live="childUuid" class="rounded-[10px] border border-innov-muted bg-white px-3.5 py-2 font-medium">
                    @foreach ($children as $option)
                        <option value="{{ $option->uuid }}" @selected($option->is($child))>{{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif

        <div class="grid gap-5 md:grid-cols-2">
            <x-portal.card title="Calendario" icon="calendar">
                <x-portal.mini-calendar :dates="$monthDates" />
            </x-portal.card>

            <x-portal.card title="Perfil del estudiante" wire:key="perfil-{{ $child->id }}">
                <div class="flex items-center gap-4">
                    <img src="{{ $child->hasPhoto() ? route('students.photo.show', $child) : asset('images/generic-student-avatar.svg') }}" alt="" class="size-[76px] shrink-0 rounded-full object-cover">
                    <div>
                        <p class="font-extrabold">{{ $child->name }}</p>
                        <p class="text-sm font-medium">{{ collect([$child->schoolGrade?->cycle?->name, $child->schoolGrade?->name])->filter()->join(' · ') }}</p>
                    </div>
                </div>

                @if ($canManagePhoto)
                    @if ($child->photo_upload_blocked)
                        <p class="text-xs text-innov-muted">La subida de foto está deshabilitada para este estudiante.</p>
                    @else
                        <div class="flex flex-wrap items-center gap-3 text-sm font-extrabold" wire:loading.class="opacity-50" wire:target="uploadPhoto({{ $child->id }})">
                            <label class="cursor-pointer text-innov-purple hover:underline">
                                {{ $child->hasPhoto() ? 'Cambiar foto' : 'Agregar foto' }}
                                <input type="file" wire:model="photoUploads.{{ $child->id }}" accept="image/*" class="sr-only">
                            </label>
                            {{-- El archivo ya subió a temporal al elegirlo; este botón hace el guardado. --}}
                            @if ($photoUploads[$child->id] ?? null)
                                <button type="button" wire:click="uploadPhoto({{ $child->id }})" class="text-innov-purple hover:underline">Guardar foto</button>
                            @endif
                            @if ($child->hasPhoto())
                                <button type="button" wire:click="removePhoto({{ $child->id }})" wire:confirm="¿Quitar la foto de {{ $child->name }}?" class="text-red-600 hover:underline">Quitar foto</button>
                            @endif
                        </div>
                        @error('photoUploads.' . $child->id)
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    @endif
                @endif
            </x-portal.card>
        </div>

        <x-portal.card title="Proyectos" icon="trophy">
            @forelse ($projects as $project)
                @php $due = $upcoming->first(fn ($entry) => $entry['project']->id === $project->id)['due_date'] ?? null; @endphp
                <a href="{{ route('parent.child.project.show', ['child' => $child, 'project' => $project]) }}" wire:navigate class="flex items-center gap-3.5 rounded-lg hover:bg-innov-bg">
                    <img src="{{ asset('images/innovartec/portal/proyecto-portada.webp') }}" alt="" class="h-16 w-[76px] shrink-0 rounded-lg object-cover">
                    <span class="min-w-0">
                        <span class="block font-extrabold">{{ $project->title }}</span>
                        @if ($project->createdBy)
                            <span class="block text-sm font-medium">Docente: {{ $project->createdBy->name }}</span>
                        @endif
                        <span class="block text-sm font-medium">{{ $due ? 'Fecha de entrega: '.$due->format('d/m/Y') : 'Sin entregas pendientes' }}</span>
                    </span>
                </a>
            @empty
                <x-portal.empty-state>Todavía no hay proyectos para su ciclo.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        <x-portal.card title="Entregas pendientes">
            @forelse ($upcoming as $entry)
                <div class="flex items-center justify-between gap-4 text-sm">
                    <span>{{ $entry['evidence']->description }} <span class="text-innov-muted">— {{ $entry['phase_name'] }}</span></span>
                    <span class="whitespace-nowrap text-innov-muted">{{ $entry['due_date']->format('d/m/Y') }}</span>
                </div>
            @empty
                <x-portal.empty-state>Sin entregas pendientes por ahora.</x-portal.empty-state>
            @endforelse
        </x-portal.card>

        @if ($fields->isNotEmpty())
            <x-portal.card title="Avance por campo de pensamiento" :href="route('parent.child.fields', $child)">
                <x-thinking-field-progress portal :fields="$fields" :use-stars="$child->isInEarlyCycle()" />
            </x-portal.card>
        @endif
    @endif
</div>
