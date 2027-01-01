<div class="flex flex-col gap-5">
    <x-portal.breadcrumb :items="['Biblioteca digital' => route('portal.library')]" current="Por revisar" />
    @include('livewire.library.notice', ['notice' => null])

    @forelse ($items as $item)
        <article class="flex flex-col gap-3 rounded-[10px] border border-innov-ink bg-white p-4 sm:flex-row sm:items-center sm:gap-4 sm:px-5" wire:key="r-{{ $item->id }}">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-[10px] {{ $types[$item->type]['soft'] }} {{ $types[$item->type]['text'] }}">
                <x-portal.icon :name="$types[$item->type]['icon']" class="size-6" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-xl font-extrabold break-words">{{ $item->title }}</h2>
                <p class="text-base font-medium break-words">{{ $item->authorLabel(auth()->user()) }}@if ($item->createdBy?->schoolGrade) · {{ $item->createdBy->schoolGrade->name }}@endif · {{ $item->created_at->timezone('America/Bogota')->translatedFormat('j \d\e F') }}</p>
                <p class="text-sm font-medium text-innov-muted">Para: {{ implode(', ', array_keys(array_filter(['docentes' => $item->for_teachers, 'estudiantes' => $item->for_students, 'familias' => $item->for_families]))) }}</p>
            </div>
            <x-portal.button :href="route('portal.library.show', $item->uuid)" size="md" class="max-sm:min-h-11">Revisar</x-portal.button>
        </article>
    @empty
        <x-portal.empty-state>No hay recursos por revisar.</x-portal.empty-state>
    @endforelse
</div>
