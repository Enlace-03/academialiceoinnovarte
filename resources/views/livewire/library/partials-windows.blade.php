@if ($editing)
    <livewire:library.library-item-form :item-uuid="$editing === 'new' ? null : $editing" :default-type="$defaultType ?? 'documento'" :key="'form-'.$editing" />
@endif
@if ($official)
    <livewire:library.official-document-form :slot-key="$official['slot']" :section="$official['section']" :replace-uuid="$official['replace']" :key="'official-'.($official['replace'] ?? $official['slot'] ?? $official['section'])" />
@endif
@if ($toDelete)
    <x-portal.delete-library-item :item="$toDelete" />
@endif
