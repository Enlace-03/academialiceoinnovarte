@props(['role'])
@php
    $message = config("portal.messages.{$role}");
    [$background, $color] = [
        'student' => ['bg-innov-green-soft', 'text-innov-green'],
        'parent' => ['bg-innov-teal-soft', 'text-innov-teal'],
        'teacher' => ['bg-innov-yellow-soft', 'text-innov-amber'],
        'director' => ['bg-innov-blue-soft', 'text-innov-blue'],
    ][$role];
@endphp
<section class="rounded-[20px] p-7 text-center text-base sm:text-xl {{ $background }}">
    <h2 class="font-normal">
        <span class="block font-medium italic">{{ $message['eyebrow'] }}</span>
        <span class="block font-display text-[clamp(2rem,5vw,3.375rem)] leading-tight {{ $color }}">{{ $message['title'] }}</span>
    </h2>
    <div class="space-y-5 font-medium">
        @foreach ($message['paragraphs'] as $paragraph)
            <p>{!! $paragraph !!}</p>
        @endforeach
    </div>
</section>
