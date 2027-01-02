<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Community\Models\DirectMessage;
use Illuminate\Notifications\Notification;

/** Campanita de un mensaje directo: una sola por conversación mientras no se lea. Sin el texto. */
final class DirectMessageReceived extends Notification
{
    public function __construct(public readonly DirectMessage $message, public readonly int $count = 1) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $name = $this->message->user->name;

        return [
            'type' => 'direct_message_received',
            'conversation' => $this->message->conversation->uuid,
            'title' => $name,
            'message' => $this->count === 1 ? "{$name} te escribió." : "{$name} te escribió {$this->count} mensajes.",
            'count' => $this->count,
            'action_url' => route('portal.chat.show', ['persona', $this->message->conversation->uuid]),
        ];
    }
}
