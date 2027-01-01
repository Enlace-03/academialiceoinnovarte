<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Community\Models\StaffPost;
use Illuminate\Notifications\Notification;

/** Publicación o aviso nuevo de directivos, solo campanita. */
final class StaffPostAnnounced extends Notification
{
    public function __construct(public readonly StaffPost $post) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'staff_post_published',
            'title' => $this->post->title,
            'message' => ($this->post->type === 'aviso' ? 'Aviso nuevo: ' : 'Publicación nueva: ')."\"{$this->post->title}\".",
            'action_url' => url('/foros/directivos/'.$this->post->uuid),
        ];
    }
}
