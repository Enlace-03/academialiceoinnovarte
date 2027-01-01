<div class="flex items-center gap-3 rounded-[10px] border border-innov-ink px-4 py-3">
    <span class="flex size-14 shrink-0 items-center justify-center rounded-[14px] bg-innov-lilac">
        <x-portal.icon name="calendar" class="size-7 text-innov-purple" />
    </span>
    <div class="min-w-0">
        <p class="text-xl font-extrabold break-words">{{ $event->title }}</p>
        <p class="text-base font-medium break-words">{{ collect([$event->dateLabel(), $event->timeLabel(), $event->place])->filter()->join(' · ') }}</p>
    </div>
</div>
