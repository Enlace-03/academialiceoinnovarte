<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Models\User;
use App\Modules\Communication\Notifications\DirectMessageMail;
use App\Modules\Communication\Notifications\DirectMessageReceived;
use App\Modules\Community\Events\DirectMessageSent;
use App\Modules\Community\Models\ChatRead;
use App\Modules\Community\Models\DirectMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;

final class NotifyDirectMessageRecipient implements ShouldQueue
{
    public function handle(DirectMessageSent $event): void
    {
        $message = $event->message;
        $conversation = $message->conversation;
        $recipient = $conversation->other($message->user);

        if (! $recipient->is_active) {
            return;
        }

        $unread = $this->unreadUpTo($recipient, $message);

        // Ya la abrió antes de que corriera la cola.
        if ($unread === 0) {
            return;
        }

        $bell = $recipient->unreadNotifications()
            ->where('data->type', 'direct_message_received')
            ->where('data->conversation', $conversation->uuid)
            ->first();
        $notification = new DirectMessageReceived($message, $unread);

        if ($bell === null) {
            $recipient->notify($notification);
        } else {
            $bell->forceFill(['data' => $notification->toArray($recipient), 'created_at' => now(), 'archived_at' => null])->save();
        }

        // Correo solo a acudientes y docentes, y solo el primero de cada tanda sin leer.
        if ($unread === 1 && $recipient->hasAnyRole(['parent', 'teacher'])) {
            $recipient->notify(new DirectMessageMail($message->user->name, route('portal.chat.show', ['persona', $conversation->uuid])));
        }
    }

    private function unreadUpTo(User $recipient, DirectMessage $message): int
    {
        $lastRead = ChatRead::query()->where('user_id', $recipient->id)
            ->where('readable_type', 'direct_conversation')
            ->where('readable_id', $message->direct_conversation_id)
            ->value('last_read_id');

        return DirectMessage::query()
            ->where('direct_conversation_id', $message->direct_conversation_id)
            ->where('user_id', $message->user_id)
            ->where('id', '<=', $message->id)
            ->where('is_hidden', false)
            ->when($lastRead !== null,
                fn ($q) => $q->where('id', '>', $lastRead),
                fn ($q) => $q->where('created_at', '>=', Carbon::parse(config('innovartec.chat_unread_since'))))
            ->count();
    }
}
