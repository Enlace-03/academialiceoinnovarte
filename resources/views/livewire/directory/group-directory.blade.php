@php use App\Modules\Institution\Support\CyclePalette; @endphp
<div class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-portal.breadcrumb :items="['Institución' => route('portal.home')]" current="Grupos" />
        @can('createStudent', \App\Models\User::class)
            <x-portal.button size="md" x-on:click="$dispatch('student-form', { gradeId: {{ $grade?->id ?? 'null' }} })" class="gap-2 max-sm:min-h-11"><x-portal.icon name="plus" class="size-3" /> Agregar estudiante</x-portal.button>
        @endcan
    </div>

    @if (session('directory-notice'))
        <p role="status" class="rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 font-medium">{{ session('directory-notice') }}</p>
    @endif

    @if (! $grade)
        <x-portal.empty-state>Todavía no hay grados activos.</x-portal.empty-state>
    @else
        <div class="grid items-start gap-5 lg:grid-cols-[320px_minmax(0,1fr)]">
            <div class="flex min-w-0 flex-col gap-4">
                @foreach ($cycles as $item)
                    <div wire:key="ciclo-{{ $item->id }}" @class(['flex items-center justify-between gap-3 rounded-[10px] border px-5 py-4', CyclePalette::get($item->order), 'ring-2 ring-current' => $item->id === $cycle?->id])>
                        <div>
                            <p class="text-xl font-extrabold">{{ $item->name }}</p>
                            <p class="font-medium text-innov-ink">{{ $item->schoolGrades->pluck('level')->join(', ') }}</p>
                        </div>
                        <button type="button" wire:click="showGrade({{ $item->schoolGrades->first()->level }})" aria-label="Ver más: {{ $item->name }}"
                            class="min-h-11 shrink-0 cursor-pointer rounded-[40px] px-5 py-1.5 text-sm font-extrabold sm:min-h-0 {{ CyclePalette::get($item->order, 'solid') }}">Ver más</button>
                    </div>
                @endforeach

                @if ($groups->isNotEmpty() || $advancedUrl)
                    <x-portal.card title="Herramientas del grupo">
                        @foreach ($groups as $group)
                            <x-portal.button variant="secondary" size="md" :navigate="false" :href="route('academic.group-sessions.create', $group)" class="max-sm:min-h-11">Entregar sesión · {{ $group->name }}</x-portal.button>
                        @endforeach
                        @if ($advancedUrl)
                            <a href="{{ $advancedUrl }}" class="font-extrabold text-innov-purple underline">Gestión avanzada</a>
                        @endif
                    </x-portal.card>
                @endif

                @if ($withoutGrade > 0 && $advancedUrl)
                    <a href="{{ $advancedUrl }}" class="rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 font-extrabold">{{ $withoutGrade }} {{ $withoutGrade === 1 ? 'estudiante' : 'estudiantes' }} sin grado</a>
                @endif
            </div>

            <section class="flex min-w-0 flex-col gap-4 rounded-[10px] border border-innov-ink bg-white p-5">
                <div class="flex flex-wrap gap-2.5" role="group" aria-label="Grados del ciclo {{ $cycle->name }}">
                    @foreach ($cycle->schoolGrades as $item)
                        <button type="button" wire:click="showGrade({{ $item->level }})" aria-pressed="{{ $item->id === $grade->id ? 'true' : 'false' }}"
                            @class(['min-h-11 cursor-pointer rounded-[40px] border px-5 py-1.5 text-sm font-extrabold sm:min-h-0', CyclePalette::get($cycle->order, 'outline') => $item->id !== $grade->id, CyclePalette::get($cycle->order, 'solid') => $item->id === $grade->id])>Grado {{ $item->level }}</button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-extrabold">Estudiantes de grado {{ $grade->level }}</h2>
                        <p class="text-sm font-medium text-innov-muted">{{ $director ? "Director de grupo: {$director->name}" : 'Sin director de grupo' }}</p>
                    </div>
                    <x-portal.search-input label="Buscar estudiante" class="max-w-xs" />
                </div>

                @if ($students->isEmpty())
                    <x-portal.empty-state>{{ $search !== '' ? "No encontramos estudiantes con “{$search}”." : 'Este grado todavía no tiene estudiantes.' }}</x-portal.empty-state>
                @else
                    <table class="w-full table-fixed text-left max-sm:block">
                        <thead class="bg-innov-lilac text-sm font-extrabold text-innov-purple max-sm:sr-only">
                            <tr>
                                <th scope="col" class="w-12 px-3 py-2">#</th>
                                <th scope="col" class="px-3 py-2">Estudiante</th>
                                <th scope="col" class="px-3 py-2">Acudiente</th>
                                <th scope="col" class="w-52 px-3 py-2">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="max-sm:block">
                            @foreach ($students as $student)
                                <tr wire:key="estudiante-{{ $student->id }}" class="border-b border-innov-line max-sm:mb-3 max-sm:block max-sm:rounded-[10px] max-sm:border max-sm:p-2">
                                    <td class="px-3 py-2.5 text-sm max-sm:hidden">{{ $loop->iteration }}</td>
                                    <td class="break-words px-3 py-2.5 font-extrabold max-sm:block max-sm:py-1">{{ $student->name }}</td>
                                    <td class="break-words px-3 py-2.5 text-sm text-innov-muted max-sm:block max-sm:py-1">{{ $student->primaryGuardian()?->name ?? 'Sin acudiente' }}</td>
                                    <td class="px-3 py-2.5 max-sm:block max-sm:py-1">
                                        <a href="{{ route('portal.students.show', $student) }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-extrabold text-innov-purple sm:min-h-0" aria-label="Ver perfil de {{ $student->name }}">Ver perfil</a>
                                        @can('updateStudent', $student)
                                            <button type="button" x-on:click="$dispatch('student-form', { uuid: '{{ $student->uuid }}' })" class="ml-2 min-h-11 cursor-pointer text-sm font-extrabold text-innov-title sm:min-h-0" aria-label="Editar a {{ $student->name }}">Editar</button>
                                        @endcan
                                        @can('deactivateStudent', $student)
                                            <button type="button" wire:click="askDelete('{{ $student->uuid }}')" class="ml-2 min-h-11 cursor-pointer text-sm font-extrabold text-innov-red sm:min-h-0" aria-label="Eliminar a {{ $student->name }}">Eliminar</button>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($total > $students->count())
                    <x-portal.button variant="secondary" size="md" wire:click="more" class="self-center max-sm:min-h-11">Ver más</x-portal.button>
                @endif
            </section>
        </div>
    @endif

    @if ($toDelete)
        <x-portal.person-delete title="Eliminar estudiante" :user="$toDelete" :detail="$toDelete->schoolGrade?->name" confirm="delete" />
    @endif

    @can('createStudent', \App\Models\User::class)
        <livewire:directory.student-form />
    @endcan
</div>
