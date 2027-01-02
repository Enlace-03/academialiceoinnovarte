@php
    $editing = $post !== null;
    $meeting = \App\Modules\Community\Support\StaffPostTypes::isMeeting($type);
    $label = 'text-sm font-extrabold';
    $field = 'min-h-11 w-full rounded-[10px] border border-innov-muted bg-white px-3 py-2 text-sm font-medium focus:outline-2 focus:outline-innov-purple';
    $error = 'text-sm font-medium text-innov-red';
    $id = $editing ? 'editar' : 'nueva';
@endphp
<div>
    @if ($editing)
        <x-portal.modal :title="'Editar '.mb_strtolower($types[$type]['label'])" :icon="$types[$type]['icon']" close="$wire.$parent.closeForm()" max-width="max-w-[640px]">
            @include('livewire.community.partials.staff-post-fields')
        </x-portal.modal>
    @elseif ($windowed)
        <x-portal.modal title="Publicar" icon="megaphone" close="$wire.$parent.closeForm()" max-width="max-w-[640px]">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Tipo de publicación">
                @foreach ($types as $value => $option)
                    <button type="button" wire:click="$set('type', '{{ $value }}')" aria-pressed="{{ $type === $value ? 'true' : 'false' }}"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-[40px] border border-innov-title bg-white px-3 text-xs font-extrabold text-innov-title aria-pressed:bg-innov-title aria-pressed:text-white sm:min-h-8">
                        <x-portal.icon :name="$option['icon']" class="size-3.5" /> {{ $option['label'] }}
                    </button>
                @endforeach
            </div>
            @include('livewire.community.partials.staff-post-fields')
        </x-portal.modal>
    @else
        <section class="flex flex-col gap-3 rounded-[10px] border border-innov-purple bg-innov-lilac p-4" aria-labelledby="publicar-titulo">
            <h2 id="publicar-titulo" class="font-extrabold text-innov-title">Publicar</h2>
            <div class="flex flex-wrap gap-2" role="group" aria-label="Tipo de publicación">
                @foreach ($types as $value => $option)
                    <button type="button" wire:click="$set('type', '{{ $value }}')" aria-pressed="{{ $type === $value ? 'true' : 'false' }}"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-[40px] border border-innov-title bg-white px-3 text-xs font-extrabold text-innov-title aria-pressed:bg-innov-title aria-pressed:text-white sm:min-h-8">
                        <x-portal.icon :name="$option['icon']" class="size-3.5" /> {{ $option['label'] }}
                    </button>
                @endforeach
            </div>
            @include('livewire.community.partials.staff-post-fields')
        </section>
    @endif
</div>
