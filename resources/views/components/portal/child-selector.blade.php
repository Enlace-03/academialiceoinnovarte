{{-- Selector de hijo (SelectsChild). Solo con más de uno. --}}
@props(['children', 'child'])
@if ($children->count() > 1)
    <label class="flex flex-wrap items-center gap-3 font-extrabold">
        Estudiante
        <select wire:model.live="childUuid" class="min-h-11 rounded-[10px] border border-innov-muted bg-white px-3.5 py-2 font-medium">
            @foreach ($children as $option)
                <option value="{{ $option->uuid }}" @selected($option->is($child))>{{ $option->name }}</option>
            @endforeach
        </select>
    </label>
@endif
