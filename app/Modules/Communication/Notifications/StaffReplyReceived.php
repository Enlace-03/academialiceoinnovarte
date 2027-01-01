<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Community\Models\StaffPostReply;
use Illuminate\Notifications\Notification;

final class StaffReplyReceived extends Notification
{
    public function __construct(public readonly StaffPostReply $reply) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'staff_reply_received',
            'title' => $this->reply->post->title,
            'message' => "{$this->reply->user->name} respondió a lo que escribiste en \"{$this->reply->post->title}\".",
            'action_url' => url('/foros/directivos/'.$this->reply->post->uuid),
        ];
    }
}
