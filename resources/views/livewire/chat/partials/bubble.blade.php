{{-- Un mensaje. Ocultar llama hide(id) del componente. --}}
<div wire:key="m-{{ $message->id }}" @class(['flex max-w-[85%] flex-col gap-1 sm:max-w-[70%]', 'items-end self-end' => $mine, 'items-start self-start' => ! $mine])>
    @if (! $mine && $showName)
        <span class="text-xs font-extrabold text-innov-title">{{ $message->user->name }}</span>
    @endif
    <div @class(['max-w-full rounded-[14px] px-3 py-2', 'bg-innov-lilac' => $mine, 'bg-[#f0f0f0]' => ! $mine, 'opacity-60' => $message->is_hidden])>
        @if ($message->content !== null && $message->content !== '')
            <p class="text-sm font-medium whitespace-pre-line [overflow-wrap:anywhere]">{{ \App\Modules\Community\Support\MessageText::html($message->content) }}</p>
        @endif
        <x-portal.community-attachments :attachments="$message->attachments" class="mt-1" />
    </div>
    <span class="flex items-center gap-2 text-[11px] font-medium text-innov-muted">
        {{ $message->created_at->copy()->timezone(config('innovartec.timezone'))->format('g:i a') }}
        @if ($message->is_hidden)
            <span class="font-extrabold text-innov-red">Oculto</span>
        @elseif ($moderates)
            <button type="button" wire:click="hide({{ $message->id }})" wire:confirm="¿Ocultar este mensaje?" class="cursor-pointer underline">Ocultar</button>
        @endif
    </span>
</div>
