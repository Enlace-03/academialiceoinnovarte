<x-portal.card title="Biblioteca digital" icon="book" :href="route('portal.library')" {{ $attributes }}>
    <x-portal.lilac-links columns="grid-cols-2 sm:grid-cols-3 lg:grid-cols-5" :links="collect(\App\Modules\Library\Support\LibraryPalette::TYPES)
        ->mapWithKeys(fn ($type) => [$type['plural'] => route('portal.library.list', $type['slug'])])->all()" />
</x-portal.card>
