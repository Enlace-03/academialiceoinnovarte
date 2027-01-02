<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Correo a un acudiente: quién escribió y sobre cuál hijo. Ni el tipo ni el texto. */
final class AgendaNoteMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $teacherName,
        public readonly string $childName,
        public readonly string $url,
        public readonly bool $needsConfirmation,
        public readonly bool $reminder = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(($this->reminder ? 'Falta tu confirmación' : 'Nota nueva en la agenda').' — Liceo Innovarte')
            ->greeting('Hola '.$notifiable->name)
            ->line("{$this->teacherName} escribió una nota sobre {$this->childName} en la agenda.");

        if ($this->needsConfirmation) {
            $mail->line('Esta nota pide que confirmes que la leíste.');
        }

        return $mail->action('Ver la nota', $this->url)->salutation('Saludos, Academia Liceo Innovarte');
    }
}
