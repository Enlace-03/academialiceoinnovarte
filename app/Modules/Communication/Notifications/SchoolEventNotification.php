<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Community\Models\SchoolEvent;
use Illuminate\Notifications\Notification;

/**
 * Avisos del calendario escolar: solo campanita, sin correo (un evento puede
 * llegar a cientos de personas). No van a la cola: quien va es el listener,
 * para que un evento sea un trabajo y no uno por destinatario.
 */
abstract class SchoolEventNotification extends Notification
{
    public function __construct(public readonly SchoolEvent $event) {}

    abstract protected function type(): string;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type(),
            'title' => $this->event->title,
            'date_label' => $this->event->dateLabel(),
            'time_label' => $this->event->timeLabel(),
            'action_url' => $this->actionUrl(),
        ];
    }

    protected function actionUrl(): string
    {
        // El de una reunión de directivos lleva a la reunión, donde se confirma.
        $post = $this->event->staffPost()->first();

        return $post !== null
            ? url('/foros/directivos/'.$post->uuid)
            : route('portal.calendar', ['evento' => $this->event->uuid]);
    }
}
