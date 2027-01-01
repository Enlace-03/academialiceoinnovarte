<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Community\Models\ForumThread;
use Illuminate\Notifications\Notification;

/** Actividad en un foro, solo campanita. Una por foro mientras siga sin leer. */
final class ForumActivity extends Notification
{
    public function __construct(public readonly ForumThread $thread, public readonly string $authorLabel) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'forum_activity',
            'forum_thread_id' => $this->thread->id,
            'title' => $this->thread->title,
            'message' => "{$this->authorLabel} publicó en \"{$this->thread->title}\".",
            'action_url' => url('/foros/'.$this->thread->uuid),
        ];
    }
}
