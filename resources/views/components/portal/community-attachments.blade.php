{{-- Fotos, documentos y links de un mensaje. Los links muestran a qué página llevan. --}}
@props(['attachments' => [], 'photos' => []])
@if (count($attachments) || count($photos))
    <div {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
        @foreach ($photos as $photo)
            <x-portal.file-preview :url="route('forum.photos.show', $photo->uuid)" name="Foto" kind="image" class="block size-20 overflow-hidden rounded-lg">
                <img src="{{ route('forum.photos.show', $photo->uuid) }}" alt="Foto adjunta" class="size-full object-cover" loading="lazy">
            </x-portal.file-preview>
        @endforeach
        @foreach ($attachments as $attachment)
            @php $chip = 'inline-flex max-w-full items-center gap-1.5 rounded-[40px] border border-innov-title px-3 py-1 text-xs font-extrabold text-innov-title max-sm:min-h-11'; @endphp
            @if ($attachment->type === 'link')
                @if ($attachment->is_youtube)
                    @php
                        $video = \Illuminate\Support\Str::afterLast(\App\Modules\Shared\Support\YoutubeUrlDetector::detect($attachment->url)['embedUrl'], '/');
                        $title = $attachment->original_filename ?: 'Video de YouTube';
                    @endphp
                    <x-portal.file-preview :url="$attachment->url" :name="$title" kind="youtube" class="flex w-full max-w-sm items-center gap-3 rounded-[10px] border border-innov-title bg-white p-2 hover:bg-innov-lilac">
                        <img src="https://i.ytimg.com/vi/{{ $video }}/mqdefault.jpg" alt="" class="h-16 w-28 shrink-0 rounded-md bg-black object-cover" loading="lazy" referrerpolicy="no-referrer">
                        <span class="min-w-0">
                            <span class="line-clamp-2 text-sm font-extrabold [overflow-wrap:anywhere]">{{ $title }}</span>
                            <span class="flex items-center gap-1 text-xs font-medium text-innov-muted"><x-portal.icon name="video" class="size-3.5" /> YouTube</span>
                        </span>
                    </x-portal.file-preview>
                @else
                    <a href="{{ $attachment->url }}" target="_blank" rel="noopener noreferrer nofollow" class="{{ $chip }}">
                        <x-portal.icon name="link" class="size-4" /> <span class="truncate">{{ $attachment->label() }}</span>
                    </a>
                @endif
            @else
                <x-portal.file-preview :url="route('community.attachments.show', $attachment)" :name="$attachment->label()" :kind="$attachment->type === 'document' ? null : 'image'" :class="$chip">
                    <x-portal.icon :name="$attachment->type === 'document' ? 'doc' : 'image'" class="size-4" /> <span class="truncate">{{ $attachment->label() }}</span>
                </x-portal.file-preview>
            @endif
        @endforeach
    </div>
@endif
