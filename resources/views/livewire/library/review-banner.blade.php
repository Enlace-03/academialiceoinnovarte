@php
    $pending = auth()->user()->checkPermissionTo('library.review')
        ? \App\Modules\Library\Models\LibraryItem::where('status', 'en_revision')->count()
        : 0;
@endphp
@if ($pending > 0)
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-innov-yellow-ink bg-white px-4 py-3">
        <p class="text-base font-extrabold">{{ $pending === 1 ? '1 recurso de estudiantes por revisar' : $pending.' recursos de estudiantes por revisar' }}</p>
        <x-portal.button :href="route('portal.library.review')" size="md" class="max-sm:min-h-11">Revisar</x-portal.button>
    </div>
@endif
