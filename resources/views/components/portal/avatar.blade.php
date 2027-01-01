@props(['user'])
<span {{ $attributes->class('inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-innov-green font-extrabold text-white') }}>
    @if ($user->hasPhoto())
        <img src="{{ route('profile.photo', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="" class="size-full object-cover">
    @else
        <span aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
    @endif
</span>
