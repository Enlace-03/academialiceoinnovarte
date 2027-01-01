@if ($editing)
    <livewire:library.library-item-form :item-uuid="$editing === 'new' ? null : $editing" :default-type="$defaultType ?? 'documento'" :key="'form-'.$editing" />
@endif
@if ($toDelete)
    <x-portal.delete-library-item :item="$toDelete" />
@endif
