{{-- Estado de lo propio que todavía no está publicado. --}}
@props(['item'])
@if ($item->status === \App\Modules\Library\Models\LibraryItem::IN_REVIEW)
    <x-portal.status-chip tone="yellow">En revisión</x-portal.status-chip>
@elseif ($item->status === \App\Modules\Library\Models\LibraryItem::REJECTED)
    <x-portal.status-chip tone="red">No aprobado</x-portal.status-chip>
@endif
