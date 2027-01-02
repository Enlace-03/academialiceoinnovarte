<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Dice quién escribió, nunca el texto: puede ser de un menor y la bandeja compartida. */
final class DirectMessageMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $authorName, public readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tienes un mensaje nuevo — Liceo Innovarte')
            ->greeting('Hola '.$notifiable->name)
            ->line("{$this->authorName} te escribió en la plataforma.")
            ->action('Ver el mensaje', $this->url)
            ->salutation('Saludos, Academia Liceo Innovarte');
    }
}
