{{-- "¿Qué significan los colores?". $items: ['dot' => clase, 'title' => .., 'help' => ..]. --}}
@props(['items', 'columns' => 'sm:grid-cols-3', 'titleClass' => 'text-lg', 'helpClass' => 'text-sm', 'headingClass' => 'text-innov-purple'])
<section class="flex flex-col gap-2.5 rounded-[10px] border border-innov-purple bg-innov-purple-soft p-5 sm:px-[23px] sm:py-4">
    <h2 class="text-xl font-extrabold {{ $headingClass }}">¿Qué significan los colores?</h2>
    <div class="grid gap-3 {{ $columns }}">
        @foreach ($items as $item)
            <div class="flex items-center gap-3 rounded-[10px] border border-innov-ink bg-white px-3 py-2">
                <span class="size-8 shrink-0 rounded-full {{ $item['dot'] }}" aria-hidden="true"></span>
                <div class="min-w-0">
                    <p class="{{ $titleClass }} font-extrabold">{{ $item['title'] }}</p>
                    <p class="{{ $helpClass }} font-medium">{{ $item['help'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
